<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Resources\AcademicSessionResource;
use App\Domains\MasterDataFacility\Services\CurriculumService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AcademicSessionController extends Controller
{
    public function __construct(
        private readonly CurriculumService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return AcademicSessionResource::collection($this->service->listSessions());
    }
}
