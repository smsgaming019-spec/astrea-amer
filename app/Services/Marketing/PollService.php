<?php

namespace App\Services\Marketing;

use App\Models\Business;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Customer polls (Growth). Server-side rules: feature check, one open poll, one vote per phone, no edits after votes. */
class PollService
{
    public function __construct(private TenantContext $tenant, private AuditLogger $audit, private EntitlementService $entitlements)
    {
    }

    /** @param array{question_en?: ?string, question_ar?: ?string, options: list<array{en?: ?string, ar?: ?string}>, closes_at?: ?string} $data */
    public function save(Business $business, ?Poll $poll, array $data, User $actor): Poll
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $poll, $data, $actor) {
            $poll ??= new Poll;
            if (! $poll->exists && Poll::count() >= Poll::MAX) {
                throw ValidationException::withMessages(['question_en' => __('polls.limit', ['max' => Poll::MAX])]);
            }
            $options = array_values(array_filter(array_map(fn ($o) => ['en' => trim((string) ($o['en'] ?? '')) ?: null, 'ar' => trim((string) ($o['ar'] ?? '')) ?: null], $data['options'] ?? []), fn ($o) => $o['en'] || $o['ar']));
            if (count($options) < Poll::MIN_OPTIONS || count($options) > Poll::MAX_OPTIONS) {
                throw ValidationException::withMessages(['options' => __('polls.options_count', ['min' => Poll::MIN_OPTIONS, 'max' => Poll::MAX_OPTIONS])]);
            }
            // Once people have voted, the options keep their meaning: only texts may be corrected, not the number.
            if ($poll->exists && $poll->votes()->exists() && count($options) !== count($poll->options)) {
                throw ValidationException::withMessages(['options' => __('polls.options_locked')]);
            }
            $before = $poll->exists ? $poll->only(['question_en', 'question_ar', 'options', 'closes_at']) : [];
            $poll->forceFill([
                'business_id' => $business->id,
                'question_en' => $data['question_en'] ?? null,
                'question_ar' => $data['question_ar'] ?? null,
                'options' => $options,
                'closes_at' => MarketingService::fromLocal($data['closes_at'] ?? null, $business->timezone),
                'created_by' => $poll->created_by ?? $actor->id,
            ]);
            $poll->status ??= 'draft';
            $poll->save();
            $this->audit->log($before ? 'poll.updated' : 'poll.created', $poll, $before, $poll->only(['question_en', 'question_ar', 'options', 'closes_at']), $actor, $business->id);

            return $poll;
        }));
    }

    /** open (closes any other open poll) | close. */
    public function action(Business $business, Poll $poll, string $action, User $actor): Poll
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $poll, $action, $actor) {
            $poll = Poll::whereKey($poll->id)->lockForUpdate()->firstOrFail();
            $before = $poll->state();
            if ($action === 'open') {
                if ($poll->closes_at && $poll->closes_at->isPast()) {
                    throw ValidationException::withMessages(['closes_at' => __('polls.closes_in_past')]);
                }
                foreach (Poll::where('status', 'open')->whereKeyNot($poll->id)->lockForUpdate()->get() as $other) {
                    $other->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
                    $this->audit->log('poll.closed', $other, ['state' => 'open'], ['state' => 'closed', 'reason' => 'another_opened'], $actor, $business->id);
                }
                $poll->forceFill(['status' => 'open', 'opened_at' => $poll->opened_at ?? now(), 'closed_at' => null])->save();
            } else {
                $poll->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
            }
            $this->audit->log('poll.'.($action === 'open' ? 'opened' : 'closed'), $poll, ['state' => $before], ['state' => $poll->state()], $actor, $business->id);

            return $poll;
        }));
    }

    public function delete(Business $business, Poll $poll, User $actor): void
    {
        $this->tenant->forBusiness($business->id, function () use ($business, $poll, $actor) {
            $this->audit->log('poll.deleted', $poll, $poll->only(['question_en', 'status']) + ['votes' => $poll->votes()->count()], [], $actor, $business->id);
            $poll->delete();
        });
    }

    /** The poll customers can answer right now, or null. */
    public function current(Business $business): ?Poll
    {
        if (! $this->entitlements->isEnabled($business, 'polls')) {
            return null;
        }

        return $this->tenant->forBusiness($business->id, fn () => Poll::where('status', 'open')->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now()))->latest('opened_at')->first());
    }

    /** @return 'voted'|'already' */
    public function vote(Business $business, Poll $poll, int $option, string $deviceHash): string
    {
        if ($option < 0 || $option >= count($poll->options)) {
            throw ValidationException::withMessages(['option' => __('polls.pick_one')]);
        }

        return $this->tenant->forBusiness($business->id, function () use ($business, $poll, $option, $deviceHash) {
            $vote = new PollVote;
            $vote->forceFill([
                'business_id' => $business->id, 'poll_id' => $poll->id, 'option' => $option, 'device_hash' => $deviceHash,
                'voted_at' => now(), 'local_date' => now()->setTimezone($business->timezone ?: config('app.timezone'))->toDateString(),
            ]);
            try {
                $vote->save();
            } catch (UniqueConstraintViolationException) {
                return 'already';
            }

            return 'voted';
        });
    }

    /** @return array{total: int, counts: list<int>} counts per option (index order), optionally limited to local dates */
    public function results(Poll $poll, ?string $from = null, ?string $to = null): array
    {
        $rows = PollVote::where('poll_id', $poll->id)
            ->when($from && $to, fn ($q) => $q->whereBetween('local_date', [$from, $to]))
            ->selectRaw('`option`, count(*) as n')->groupBy('option')->pluck('n', 'option');
        $counts = [];
        foreach (array_keys($poll->options) as $i) {
            $counts[] = (int) ($rows[$i] ?? 0);
        }

        return ['total' => array_sum($counts), 'counts' => $counts];
    }
}
