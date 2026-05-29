<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| laravel-czsk — ukážky integrácie v Laravel aplikácii
|--------------------------------------------------------------------------
|
| Tento súbor je ilustračný (nespúšťa sa) — ukazuje, ako package zapojiť
| do reálnej Laravel appky: FormRequest, Eloquent model s castmi a controller
| ktorý ťahá firemné údaje z ARES/RPO.
|
*/

namespace App\Examples;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Markuska\Czsk\Casts\AsIban;
use Markuska\Czsk\Casts\AsIco;
use Markuska\Czsk\Exceptions\LookupException;
use Markuska\Czsk\Facades\Czsk;
use Markuska\Czsk\Rules\ValidDic;
use Markuska\Czsk\Rules\ValidIban;
use Markuska\Czsk\Rules\ValidIco;

/*
|--------------------------------------------------------------------------
| 1) FormRequest s validáciou
|--------------------------------------------------------------------------
*/
class StoreSupplierRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ico' => ['required', 'string', new ValidIco],
            'dic' => ['nullable', 'string', new ValidDic('CZ')],
            'iban' => ['required', 'string', new ValidIban(['CZ', 'SK'])],
        ];
    }
}

/*
|--------------------------------------------------------------------------
| 2) Eloquent model — stĺpce sa automaticky castnú na value objekty
|--------------------------------------------------------------------------
|
| class Supplier extends Model
| {
|     protected $fillable = ['name', 'ico', 'iban'];
|
|     protected function casts(): array
|     {
|         return [
|             'ico' => AsIco::class,
|             'iban' => AsIban::class,
|         ];
|     }
| }
|
| $supplier->ico;             // Markuska\Czsk\ValueObjects\Ico
| $supplier->ico->formatted() // "270 743 58"
| $supplier->iban->bankCode() // "0800"
*/

/*
|--------------------------------------------------------------------------
| 3) Controller — autofill firemných údajov podľa IČO
|--------------------------------------------------------------------------
*/
class SupplierLookupController
{
    /**
     * GET /api/suppliers/lookup/{ico}
     */
    public function lookup(string $ico): JsonResponse
    {
        try {
            // Auto-detekcia CZ/SK + cachovanie (default 24 h).
            $company = Czsk::company($ico);
        } catch (LookupException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json([
            'name' => $company->name,
            'ico' => $company->ico,
            'dic' => $company->dic,
            'address' => $company->fullAddress(),
            'active' => $company->active,
            'source' => $company->source, // 'ares' | 'finstat' | 'rpo'
        ]);
    }

    /**
     * Príklad: vytvorenie dodávateľa s predvyplnením z registra.
     */
    public function store(StoreSupplierRequest $request): Supplier
    {
        $company = Czsk::company($request->string('ico')->value());

        return Supplier::create([
            'name' => $company->name,
            'ico' => $request->string('ico')->value(),  // cast AsIco zvaliduje a znormalizuje
            'iban' => $request->string('iban')->value(), // cast AsIban znormalizuje
        ]);
    }
}
