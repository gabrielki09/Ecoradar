<?php

namespace App\Http\Controllers\Company;

use App\Enum\ProfileTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\CompanyProfileUpdateRequest;
use App\Models\Company\Company;
use App\Services\Company\CompanyService;
use App\Support\CollectionAccess;
use Illuminate\Http\Request;

class CompanyProfileController extends Controller
{
    public function __construct(
        protected CompanyService $companyService
    ){}

    private function profile(Request $request, int $companyId): Company
    {
        $user = $request->user();
        abort_unless($user->profile_type === ProfileTypes::COMPANY && CollectionAccess::provider($user), 403);

        return resolveProvider($user, $companyId, responsibleOnly: true);
    }

    public function show(Request $request, int $companyId)
    {
        $company = $this->profile(
            $request, $companyId
        )->load([
            'cities',
            'wasteCategories',
            'openingHours',
            'collectionPoints'
        ]);

        return apiSuccess('Dados da empresa.', ['company' => $company]);
    }

    public function update(CompanyProfileUpdateRequest $request, int $companyId)
    {
        return apiSuccess('Perfil da empresa atualizado.', [
            'company' => $this->companyService->update($request->validated(), $this->profile($request, $companyId))

        ]);
    }
}
