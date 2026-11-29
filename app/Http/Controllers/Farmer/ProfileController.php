<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\User;
use App\Services\FarmerEmailVerification;
use App\Services\QrCodeService;
use App\Services\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function show(): View
    {
        $farmer = Auth::user()->farmer;
        $farmer?->loadMissing('user');

        return view('farmer.profile', compact('farmer'));
    }

    public function updateEmail(Request $request, FarmerEmailVerification $verification): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validateWithBag('farmerEmail', [
            'email' => ['required', 'string', 'lowercase', 'email', 'regex:/^[a-z0-9._%+-]+@gmail\.com$/', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        if ($user->email === $validated['email']) {
            return to_route('farmer.profile', ['edit' => 1])->with('status', 'email-unchanged');
        }

        $user->forceFill(['email' => $validated['email'], 'email_verified_at' => null])->save();

        return to_route('farmer.profile', ['edit' => 1])->with('status', $verification->send($user));
    }

    public function viewValidId(): StreamedResponse
    {
        $farmer = Auth::user()->farmer;

        if (! $farmer || ! $farmer->valid_id_path) {
            abort(404, 'Valid ID not found.');
        }

        if (! Storage::disk('private')->exists($farmer->valid_id_path)) {
            abort(404, 'Valid ID file not found.');
        }

        return Storage::disk('private')->response($farmer->valid_id_path);
    }

    public function update(Request $request, QrCodeService $qrCodeService, RecommendationService $recommendationService): RedirectResponse
    {
        $user = Auth::user();
        $isAssociationMember = $request->boolean('association_membership');

        $validated = $request->validate([
            'address' => 'required|string',
            'barangay' => [
                  'required',
                  'in:A. Bonifacio,Abad Santos,Aguinaldo,Antipolo,Beguin,Bical,Bonga,Butag,Cadandanan,Calomagon,Calpi,Cocok-Cabitan,Daganas,Danao,Dolos,E. Quirino,Fabrica,Gate,Benigno S. Aquino,Inararan,J. Gerona,J.P. Laurel,Jamorawon,Lajong,Libertad,Magsaysay,Managanaga,Marinab,Nasuje,Montecalvario,N. Roque,Namo,Obrero,Osmeña,Otavi,Padre Diaz,Palale,Quezon,R. Gerona,Recto,M. Roxas,Sagrada,San Francisco,San Isidro,San Juan Bag-o,San Juan Daan,San Rafael,San Ramon,San Vicente,Santa Remedios,Santa Teresita,Sigad,Somagongsong,G. Del Pilar,Taromata,Zone I Pob.,Zone II Pob.,Zone III Pob.,Zone IV Pob.,Zone V Pob.,Zone VI Pob.,Zone VII Pob.,Zone VIII Pob.',
                 ],
            'contact_number' => [
                  'nullable',
                  'digits:11',
                  ],
            'birthdate' => 'required|date|before:today',
            'land_size' => 'required|numeric|min:0.01',

            'association_membership' => 'boolean',
            'four_ps_membership' => 'boolean',
            'farmer_association' => $isAssociationMember
                ? [
                    'required',
                    'string',
                    'max:255',
                    Rule::in(config('farmer_associations', [])),
                ]
                : 'nullable',

            'valid_id' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'farmer_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $validated['contact_number'] = array_key_exists('contact_number', $validated)
            ? ($validated['contact_number'] ?? '')
            : ($user->farmer?->contact_number ?? '');
        $validated['association_membership'] = $isAssociationMember;
        $validated['farmer_association'] = $isAssociationMember
            ? $validated['farmer_association']
            : null;
        $validated['four_ps_membership'] = $request->boolean('four_ps_membership');

        if ($request->hasFile('valid_id')) {
    $path = $request->file('valid_id')->store('farmer-valid-ids', 'private');
    $validated['valid_id_path'] = $path;
}

        if ($request->hasFile('farmer_photo')) {
            $path = $request->file('farmer_photo')->store('farmer-photos', 'public');
            $validated['farmer_photo_path'] = $path;
        }

        unset($validated['valid_id']);
        unset($validated['farmer_photo']);

        $farmer = Farmer::updateOrCreate(
            ['user_id' => $user->id],
            array_merge($validated, ['profile_completed' => true])
        );

        try {
    $qrCodeService->generateForFarmer($farmer);
} catch (\Exception $e) {
    // QR generation failed
}

        $recommendationService->generateForFarmer($farmer->fresh());

        return back()->with('success', 'Profile updated successfully.');
    }

    public function qrCode(): View|RedirectResponse
    {
        $farmer = Auth::user()->farmer;

        if (! $farmer || ! $farmer->profile_completed) {
            return redirect()->route('farmer.profile')
                ->with('error', 'Please complete your profile first.');
        }

        return view('farmer.qr-code', compact('farmer'));
    }

    public function downloadQr(QrCodeService $qrCodeService): StreamedResponse|RedirectResponse
    {
        $farmer = Auth::user()->farmer;

        if (! $farmer?->qr_code_path || ! $farmer->qr_code_token || ! Storage::disk('public')->exists($farmer->qr_code_path)) {
            return back()->with('error', 'QR code not available.');
        }

        return response()->streamDownload(
            fn () => $qrCodeService->outputDownloadPng($farmer->qr_code_token),
            'fams-qr-'.$farmer->id.'.png',
            ['Content-Type' => 'image/png']
        );
    }
}
