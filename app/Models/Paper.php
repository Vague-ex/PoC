<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Paper extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'authors', 'co_authors', 'adviser', 'keywords', 'year_published',
        'agency', 'category', 'abstract', 'file_path',
        'campus', 'college', 'subject_area', 'access_level',
        'status', 'remarks', 'submitted_by',
    ];

    protected function casts(): array
    {
        return [
            'year_published' => 'integer',
            'views' => 'integer',
            'downloads' => 'integer',
            'likes' => 'integer',
        ];
    }

    public function depositor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /* ── scopes ─────────────────────────────────────────────────────── */

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', 'approved');
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', 'pending');
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Objective 3 - search filtering. Each filter is applied together with the
     * others, and an absent filter is simply skipped.
     */
    public function scopeFiltered(Builder $q, array $f): Builder
    {
        if (!empty($f['q'])) {
            $term = '%' . $f['q'] . '%';
            $q->where(function (Builder $w) use ($term) {
                foreach (['title', 'authors', 'co_authors', 'abstract', 'keywords'] as $col) {
                    $w->orWhere($col, 'like', $term);
                }
            });
        }
        foreach ([
            'year' => 'year_published', 'adviser' => 'adviser', 'college' => 'college',
            'subject_area' => 'subject_area', 'campus' => 'campus', 'category' => 'category',
        ] as $key => $column) {
            if (!empty($f[$key])) {
                $q->where($column, $f[$key]);
            }
        }
        return $q;
    }

    /* ── tiered access (Objective 5) ─────────────────────────────────── */

    /**
     * The description of every approved holding is public. Only the document is
     * tiered: a restricted holding is released to any authenticated institutional
     * user, a withheld one to no one but the administrator who holds custody.
     */
    public function releasableTo(?User $user): bool
    {
        if ($this->access_level === 'withheld') {
            return $user?->isAdmin() ?? false;
        }
        return $user !== null;
    }

    public function isWithheld(): bool
    {
        return $this->access_level === 'withheld';
    }

    /**
     * Who may read the description. Approval makes it public; before that it is
     * visible to the people who act on it - the research teachers who clear the
     * queue, and the depositor waiting on them.
     *
     * The approval queue lists pending holdings and links each title to its
     * record, so gating the record on approval alone pointed every row in that
     * queue at a 404: a research teacher was asked to approve a paper the system
     * would not let them open.
     */
    public function visibleTo(?User $user): bool
    {
        return $this->status === 'approved'
            || ($user?->isStaff() ?? false)
            || ($user !== null && $this->submitted_by === $user->id);
    }

}
