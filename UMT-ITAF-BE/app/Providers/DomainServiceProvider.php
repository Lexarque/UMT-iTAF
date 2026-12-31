<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\AdminSupport\Repositories\Contracts\AdminGovernanceRepositoryInterface;
use App\Domains\AdminSupport\Repositories\Contracts\AdminRbacRepositoryInterface;
use App\Domains\AdminSupport\Repositories\Contracts\ReferenceOptionRepositoryInterface;
use App\Domains\AdminSupport\Repositories\Eloquent\EloquentAdminGovernanceRepository;
use App\Domains\AdminSupport\Repositories\Eloquent\EloquentAdminRbacRepository;
use App\Domains\AdminSupport\Repositories\Eloquent\EloquentReferenceOptionRepository;
use App\Domains\DashboardInsight\Repositories\Contracts\DashboardMetricsRepositoryInterface;
use App\Domains\DashboardInsight\Repositories\Contracts\ExecutiveInsightRepositoryInterface;
use App\Domains\DashboardInsight\Repositories\Eloquent\EloquentDashboardMetricsRepository;
use App\Domains\DashboardInsight\Repositories\Eloquent\EloquentExecutiveInsightRepository;
use App\Domains\MasterDataFacility\Repositories\Contracts\CurriculumRepositoryInterface;
use App\Domains\MasterDataFacility\Repositories\Contracts\FacilityRepositoryInterface;
use App\Domains\MasterDataFacility\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Domains\MasterDataFacility\Repositories\Eloquent\EloquentCurriculumRepository;
use App\Domains\MasterDataFacility\Repositories\Eloquent\EloquentFacilityRepository;
use App\Domains\MasterDataFacility\Repositories\Eloquent\EloquentOrganizationRepository;
use App\Shared\Adapters\Contracts\AiServiceAdapterInterface;
use App\Shared\Adapters\Contracts\MailerAdapterInterface;
use App\Shared\Adapters\Contracts\MyNemoHrAdapterInterface;
use App\Shared\Adapters\Contracts\PdfLetterAdapterInterface;
use App\Shared\Adapters\Gemini\GeminiAiServiceAdapter;
use App\Shared\Adapters\LaravelMailerAdapter;
use App\Shared\Adapters\MockAiServiceAdapter;
use App\Shared\Adapters\MockMyNemoHrAdapter;
use App\Shared\Adapters\MockPdfLetterAdapter;
use Illuminate\Support\ServiceProvider;

/**
 * Registers DDD Repository and External Adapter bindings (SDD Chapter 2).
 * Swap mock adapters here when live MyNemo/HR, AI, and PDF credentials are provisioned.
 */
final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // External Adapter Bindings (swappable with live adapters in production)
        $this->app->bind(AiServiceAdapterInterface::class, function ($app): AiServiceAdapterInterface {
            $driver = strtolower((string) config('services.ai.driver', 'mock'));
            $enabled = (bool) config('services.ai.enabled', false);

            if ($driver === 'gemini' && $enabled) {
                return $app->make(GeminiAiServiceAdapter::class);
            }

            return $app->make(MockAiServiceAdapter::class);
        });
        $this->app->bind(MyNemoHrAdapterInterface::class, MockMyNemoHrAdapter::class);
        $this->app->bind(PdfLetterAdapterInterface::class, MockPdfLetterAdapter::class);
        $this->app->bind(MailerAdapterInterface::class, LaravelMailerAdapter::class);

        // Domain Repository Bindings (Repository -> Service -> Controller)
        $this->app->bind(
            ReferenceOptionRepositoryInterface::class,
            EloquentReferenceOptionRepository::class,
        );
        $this->app->bind(
            AdminRbacRepositoryInterface::class,
            EloquentAdminRbacRepository::class,
        );
        $this->app->bind(
            AdminGovernanceRepositoryInterface::class,
            EloquentAdminGovernanceRepository::class,
        );
        $this->app->bind(
            DashboardMetricsRepositoryInterface::class,
            EloquentDashboardMetricsRepository::class,
        );
        $this->app->bind(
            ExecutiveInsightRepositoryInterface::class,
            EloquentExecutiveInsightRepository::class,
        );
        $this->app->bind(
            OrganizationRepositoryInterface::class,
            EloquentOrganizationRepository::class,
        );
        $this->app->bind(
            CurriculumRepositoryInterface::class,
            EloquentCurriculumRepository::class,
        );
        $this->app->bind(
            FacilityRepositoryInterface::class,
            EloquentFacilityRepository::class,
        );
    }
}
