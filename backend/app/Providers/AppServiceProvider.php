<?php

namespace App\Providers;

use App\Models\CourseSession;
use App\Models\Justification;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Policies\CourseSessionPolicy;
use App\Policies\JustificationPolicy;
use App\Policies\SchoolClassPolicy;
use App\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Gate::policy(CourseSession::class, CourseSessionPolicy::class);
        Gate::policy(Justification::class, JustificationPolicy::class);
    }
}
