<?php

namespace App\Support;

use App\Models\AvecCycle;
use App\Models\AvecMember;

/**
 * The rules of an AVEC on A4, to be read aloud and signed by all: the form of the training guide 2.1.6 for the DRC
 * (annex 2), filled with the rules of the cycle. What the register does not know is left as lines to write on.
 */
class AvecRulesPdf
{
    public function __construct(private AvecCycle $cycle) {}

    public function make(): \Barryvdh\DomPDF\PDF
    {
        return BookletPdf::draw('avec.rules-pdf', $this->data())->setPaper('a4');
    }

    public function name(): string
    {
        return 'reglement-' . (\Illuminate\Support\Str::slug($this->cycle->name) ?: 'avec') . "-cycle-{$this->cycle->number}.pdf";
    }

    public function data(): array
    {
        $members = $this->cycle->members()->whereNull('left_on')->with('user')->get();

        return [
            'cycle' => $this->cycle, 'rules' => $this->cycle->rules ?? [], 'members' => $members, 'sacco' => $this->cycle->sacco,
            'committee' => collect(AvecMember::ROLES)->map(fn ($count, $role) => $members->where('role', $role)->map(fn ($member) => $member->user->name)->pad($count, null)->values()),
        ];
    }
}
