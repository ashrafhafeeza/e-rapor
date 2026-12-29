<?php

namespace App\View\Composers;

use App\Domains\Administration\Services\AcademicPeriodContextService;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AcademicPeriodContextComposer
{
    public function __construct(private AcademicPeriodContextService $contextService) {}

    public function compose(View $view): void
    {
        $user = $view->getData()['user'] ?? Auth::user();

        if ($user instanceof User) {
            $view->with('academicContext', $this->contextService->resolve($user));
        }
    }
}
