<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Providers;

use App\Modules\QualityModule\Console\Commands\BootstrapFormsCommand;
use App\Modules\QualityModule\Console\Commands\ImportCsvCriteriaCommand;
use App\Modules\QualityModule\Console\Commands\ImportLegacyDatasetCommand;
use App\Modules\QualityModule\Console\Commands\SeedQualityData;
use App\Modules\QualityModule\Events\CalibrationCreated;
use App\Modules\QualityModule\Events\CoachingCommitmentAssigned;
use App\Modules\QualityModule\Events\CoachingSessionCompleted;
use App\Modules\QualityModule\Events\CoachingSessionScheduled;
use App\Modules\QualityModule\Events\CriteriaVersionCreated;
use App\Modules\QualityModule\Events\EvaluationCreated;
use App\Modules\QualityModule\Events\FeedbackAdded;
use App\Modules\QualityModule\Events\ImprovementPlanCreated;
use App\Modules\QualityModule\Listeners\LogCriteriaVersionCreated;
use App\Modules\QualityModule\Listeners\LogEvaluationAudit;
use App\Modules\QualityModule\Listeners\LogFeedbackAudit;
use App\Modules\QualityModule\Listeners\SendCoachingCompletedNotification;
use App\Modules\QualityModule\Listeners\SendCoachingScheduledNotification;
use App\Modules\QualityModule\Listeners\SendCommitmentAssignedNotification;
use App\Modules\QualityModule\Listeners\SendEvaluationNotification;
use App\Modules\QualityModule\Listeners\SendImprovementPlanCreatedNotification;
use App\Modules\QualityModule\Listeners\UpdateQueueScoreAverages;
use App\Modules\QualityModule\Livewire\CalibrationCompare;
use App\Modules\QualityModule\Livewire\CalibrationCreate;
use App\Modules\QualityModule\Livewire\CalibrationEvaluationEntry;
use App\Modules\QualityModule\Livewire\CalibrationForm;
use App\Modules\QualityModule\Livewire\CalibrationIndex;
use App\Modules\QualityModule\Livewire\CalibrationReview;
use App\Modules\QualityModule\Livewire\CalibrationShow;
use App\Modules\QualityModule\Livewire\CoachingFollowUp;
use App\Modules\QualityModule\Livewire\CoachingForm;
use App\Modules\QualityModule\Livewire\CoachingIndex;
use App\Modules\QualityModule\Livewire\CoachingShow;
use App\Modules\QualityModule\Livewire\CriteriaForm;
use App\Modules\QualityModule\Livewire\CriteriaList;
use App\Modules\QualityModule\Livewire\CriteriaShow;
use App\Modules\QualityModule\Livewire\EvaluationIndex;
use App\Modules\QualityModule\Livewire\EvaluationResult;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Livewire\EvaluatorAssignmentIndex;
use App\Modules\QualityModule\Livewire\FeedbackForm;
use App\Modules\QualityModule\Livewire\FormBuilder;
use App\Modules\QualityModule\Livewire\FormForm;
use App\Modules\QualityModule\Livewire\FormIndex;
use App\Modules\QualityModule\Livewire\FormShow;
use App\Modules\QualityModule\Livewire\ImprovementPlanForm;
use App\Modules\QualityModule\Livewire\ImprovementPlanIndex;
use App\Modules\QualityModule\Livewire\ImprovementPlanShow;
use App\Modules\QualityModule\Livewire\InteractionSelector;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Livewire\QualityIntelligence;
use App\Modules\QualityModule\Livewire\QueueQualityConfig;
use App\Modules\QualityModule\Livewire\RedFlagIndex;
use App\Modules\QualityModule\Models\CalibrationLog;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\CoachingCommitment;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluatorAssignment;
use App\Modules\QualityModule\Models\Feedback;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\ImprovementPlan;
use App\Modules\QualityModule\Models\ManualInteraction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use App\Modules\QualityModule\Observers\EvaluationObserver;
use App\Modules\QualityModule\Policies\CalibrationParticipantPolicy;
use App\Modules\QualityModule\Policies\CalibrationPolicy;
use App\Modules\QualityModule\Policies\CalibrationSessionPolicy;
use App\Modules\QualityModule\Policies\CoachingCommitmentPolicy;
use App\Modules\QualityModule\Policies\CoachingSessionPolicy;
use App\Modules\QualityModule\Policies\CriteriaPolicy;
use App\Modules\QualityModule\Policies\EvaluationPolicy;
use App\Modules\QualityModule\Policies\EvaluatorAssignmentPolicy;
use App\Modules\QualityModule\Policies\FeedbackPolicy;
use App\Modules\QualityModule\Policies\FormPolicy;
use App\Modules\QualityModule\Policies\ImprovementPlanPolicy;
use App\Modules\QualityModule\Policies\ManualInteractionPolicy;
use App\Modules\QualityModule\Policies\QueueConfigurationPolicy;
use App\Modules\QualityModule\Policies\RedFlagPolicy;
use App\Modules\QualityModule\Repositories\EloquentCriteriaRepository;
use App\Modules\QualityModule\Repositories\EloquentEvaluationRepository;
use App\Shared\Contracts\Quality\CriteriaRepositoryInterface;
use App\Shared\Contracts\Quality\EvaluationRepositoryInterface;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            EvaluationRepositoryInterface::class,
            EloquentEvaluationRepository::class,
        );

        $this->app->singleton(
            CriteriaRepositoryInterface::class,
            EloquentCriteriaRepository::class,
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/Views', 'quality');

        if (file_exists(__DIR__.'/../Routes/web.php')) {
            Route::middleware(['web', 'auth', 'verified'])
                ->prefix('quality')
                ->name('quality.')
                ->group(__DIR__.'/../Routes/web.php');
        }

        Evaluation::observe(EvaluationObserver::class);

        $this->registerLivewireComponents();
        $this->registerPolicies();
        $this->registerEventListeners();
        $this->registerCommands();
    }

    private function registerLivewireComponents(): void
    {
        Livewire::component('quality.evaluation-index', EvaluationIndex::class);
        Livewire::component('quality.evaluator-assignment-index', EvaluatorAssignmentIndex::class);
        Livewire::component('quality.evaluation-station', EvaluationStation::class);
        Livewire::component('quality.evaluation-result', EvaluationResult::class);
        Livewire::component('quality.feedback-form', FeedbackForm::class);
        Livewire::component('quality.calibration-form', CalibrationForm::class);
        Livewire::component('quality.calibration-index', CalibrationIndex::class);
        Livewire::component('quality.calibration-create', CalibrationCreate::class);
        Livewire::component('quality.calibration-compare', CalibrationCompare::class);
        Livewire::component('quality.calibration-evaluation-entry', CalibrationEvaluationEntry::class);
        Livewire::component('quality.calibration-show', CalibrationShow::class);
        Livewire::component('quality.calibration-review', CalibrationReview::class);
        Livewire::component('quality.criteria-list', CriteriaList::class);
        Livewire::component('quality.criteria-form', CriteriaForm::class);
        Livewire::component('quality.queue-quality-config', QueueQualityConfig::class);
        Livewire::component('quality.quality-dashboard', QualityDashboard::class);
        Livewire::component('quality.quality-intelligence', QualityIntelligence::class);
        Livewire::component('quality.interaction-selector', InteractionSelector::class);
        Livewire::component('quality.form-index', FormIndex::class);
        Livewire::component('quality.form-form', FormForm::class);
        Livewire::component('quality.form-builder', FormBuilder::class);
        Livewire::component('quality.form-show', FormShow::class);
        Livewire::component('quality.criteria-show', CriteriaShow::class);
        Livewire::component('quality.red-flag-index', RedFlagIndex::class);
        Livewire::component('quality.coaching-index', CoachingIndex::class);
        Livewire::component('quality.coaching-form', CoachingForm::class);
        Livewire::component('quality.coaching-show', CoachingShow::class);
        Livewire::component('quality.coaching-follow-up', CoachingFollowUp::class);
        Livewire::component('quality.improvement-plan-index', ImprovementPlanIndex::class);
        Livewire::component('quality.improvement-plan-form', ImprovementPlanForm::class);
        Livewire::component('quality.improvement-plan-show', ImprovementPlanShow::class);
    }

    private function registerPolicies(): void
    {
        Gate::policy(Evaluation::class, EvaluationPolicy::class);
        Gate::policy(EvaluatorAssignment::class, EvaluatorAssignmentPolicy::class);
        Gate::policy(ManualInteraction::class, ManualInteractionPolicy::class);
        Gate::policy(Criteria::class, CriteriaPolicy::class);
        Gate::policy(Feedback::class, FeedbackPolicy::class);
        Gate::policy(CalibrationLog::class, CalibrationPolicy::class);
        Gate::policy(CalibrationSession::class, CalibrationSessionPolicy::class);
        Gate::policy(CalibrationParticipant::class, CalibrationParticipantPolicy::class);
        Gate::policy(Form::class, FormPolicy::class);
        Gate::policy(RedFlagCriteria::class, RedFlagPolicy::class);
        Gate::policy(QueueConfiguration::class, QueueConfigurationPolicy::class);
        Gate::policy(CoachingSession::class, CoachingSessionPolicy::class);
        Gate::policy(CoachingCommitment::class, CoachingCommitmentPolicy::class);
        Gate::policy(ImprovementPlan::class, ImprovementPlanPolicy::class);
    }

    private function registerEventListeners(): void
    {
        Event::listen(
            EvaluationCreated::class,
            SendEvaluationNotification::class,
        );
        Event::listen(
            EvaluationCreated::class,
            UpdateQueueScoreAverages::class,
        );
        Event::listen(
            CalibrationCreated::class,
            UpdateQueueScoreAverages::class,
        );
        Event::listen(
            EvaluationCreated::class,
            LogEvaluationAudit::class,
        );
        Event::listen(
            FeedbackAdded::class,
            LogFeedbackAudit::class,
        );
        Event::listen(
            CriteriaVersionCreated::class,
            LogCriteriaVersionCreated::class,
        );
        Event::listen(
            CoachingSessionScheduled::class,
            SendCoachingScheduledNotification::class,
        );
        Event::listen(
            CoachingSessionCompleted::class,
            SendCoachingCompletedNotification::class,
        );
        Event::listen(
            CoachingCommitmentAssigned::class,
            SendCommitmentAssignedNotification::class,
        );
        Event::listen(
            ImprovementPlanCreated::class,
            SendImprovementPlanCreatedNotification::class,
        );
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SeedQualityData::class,
                ImportCsvCriteriaCommand::class,
                ImportLegacyDatasetCommand::class,
                BootstrapFormsCommand::class,
            ]);
        }
    }
}
