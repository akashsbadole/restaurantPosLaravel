<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LegalController extends Controller
{
    private function ctx(): array
    {
        return [
            'versions' => config('compliance.versions'),
            'retention' => config('compliance.retention'),
            'processors' => config('compliance.processors'),
            'legalBases' => config('compliance.legal_bases'),
            'breachDeadlines' => config('compliance.breach_notification_deadlines'),
        ];
    }

    public function privacy(): View
    {
        return view('legal.privacy', $this->ctx());
    }

    public function terms(): View
    {
        return view('legal.terms', $this->ctx());
    }

    public function cookies(): View
    {
        return view('legal.cookies', $this->ctx());
    }

    public function compliance(): View
    {
        return view('legal.compliance', $this->ctx());
    }

    public function processors(): View
    {
        return view('legal.processors', $this->ctx());
    }

    public function security(): View
    {
        return view('legal.security', $this->ctx());
    }

    public function ip(): View
    {
        return view('legal.ip', $this->ctx());
    }
}
