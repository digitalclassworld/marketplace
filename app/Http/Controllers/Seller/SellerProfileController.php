<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\SellerProfileUpdateRequest;
use App\Models\BusinessListing;
use App\Services\SellerLegacyDataService;
use App\Support\PersistentUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerProfileController extends Controller
{
    /**
     * Display the seller profile page.
     */
    public function edit(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $seller = $this->resolveSeller($user);
        $user->loadMissing(['seller.businessDetail']);

        if (empty($user->avatar)) {
            $fallbackLogo = $seller->user?->avatar ?: ($seller->businessDetail?->logo ?: null);
            if (!empty($fallbackLogo) && !str_contains($fallbackLogo, 'camera_placeholder')) {
                $user->avatar = $fallbackLogo;
            }
        }

        return view('seller.profile', [
            'seller' => $seller,
            'user'   => $user,
        ]);
    }

    /**
     * Update permitted seller profile information.
     */
    public function update(SellerProfileUpdateRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $seller = $this->resolveSeller($user);
        $validated = $request->validated();

        // Persist uploaded avatar outside the DB transaction so DDL checks never commit prematurely
        \App\Models\Seller::ensureSidebarSettingsColumnExist();
        $newAvatar = null;
        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $ext;
            $newAvatar = PersistentUpload::save($file, 'avatars', $filename);
        } elseif (!empty($validated['avatar_data'])) {
            $newAvatar = PersistentUpload::saveDataUrl($validated['avatar_data'], 'avatars', 'avatar_' . $user->id);
        } elseif (!empty($validated['avatar_url'])) {
            $newAvatar = trim((string) $validated['avatar_url']);
        }

        DB::beginTransaction();
        try {
            $oldUserName = trim((string) $user->name);
            $oldBizName = trim((string) ($seller->businessDetail?->business_name ?? ''));

            if ($newAvatar !== null) {
                $user->avatar = $newAvatar;
            }

            // Update permitted User fields (including Instructor Headline / Profession)
            $userUpdate = [
                'name'   => $validated['name'],
                'email'  => $validated['email'],
                'phone'  => $validated['phone'],
                'avatar' => $user->avatar,
            ];
            if (array_key_exists('profession', $validated) && trim((string) ($validated['profession'] ?? '')) !== '') {
                $userUpdate['profession'] = trim((string) $validated['profession']);
            } elseif (array_key_exists('profession', $validated)) {
                $userUpdate['profession'] = null;
            }
            $user->update($userUpdate);

            $effectiveLogo = $user->avatar ?: ($seller->businessDetail?->logo ?: null);

            $submittedBizName = trim((string) ($validated['business_name'] ?? ''));
            $prevBizName = trim((string) $request->input('prev_business_name', $oldBizName));
            $isIndividual = str_contains(strtolower((string) ($seller->account_type ?? '')), 'individual');
            if ($submittedBizName === '') {
                $effectiveBizName = $validated['name'];
            } elseif (
                $isIndividual
                && $validated['name'] !== $oldUserName
                && ($submittedBizName === $prevBizName || $submittedBizName === $oldUserName || $submittedBizName === $oldUserName . "'s Store")
            ) {
                $effectiveBizName = $validated['name'];
            } else {
                $effectiveBizName = $submittedBizName;
            }

            $bizPayload = [
                'business_name'        => $effectiveBizName,
                'business_email'       => $validated['business_email'] ?? $validated['email'],
                'business_phone'       => $validated['business_phone'] ?? $validated['phone'],
                'website'              => $validated['website'] ?? null,
                'address'              => $validated['address'] ?? null,
                'city'                 => $validated['city'] ?? null,
                'state'                => $validated['state'] ?? null,
                'pincode'              => $validated['pincode'] ?? null,
                'business_description' => $validated['business_description'] ?? null,
                'logo'                 => $effectiveLogo,
            ];
            if (array_key_exists('business_category', $validated)) {
                $bizPayload['business_category'] = trim((string) ($validated['business_category'] ?? '')) ?: null;
            }
            if ($request->boolean('sidebar_settings_submitted')) {
                $submittedTabs = $request->input('sidebar_tabs', []);
                $sidebarVis = [];
                foreach (array_keys(\App\Models\Seller::SIDEBAR_TABS) as $tabKey) {
                    $sidebarVis[$tabKey] = !empty($submittedTabs[$tabKey]);
                }
                $bizPayload['sidebar_settings'] = $sidebarVis;
            }

            // Update or create SellerBusinessDetail across this seller and any linked/duplicate seller rows
            $relatedIds = SellerLegacyDataService::relatedSellerIds($seller);
            if (empty($relatedIds)) {
                $relatedIds = [$seller->id];
            }
            foreach ($relatedIds as $relSellerId) {
                \App\Models\SellerBusinessDetail::updateOrCreate(
                    ['seller_id' => $relSellerId],
                    $bizPayload
                );
            }

            // Keep linked legacy ElearnTutor profile in sync when present
            $tutorIds = SellerLegacyDataService::relatedTutorIds($seller);
            if (!empty($tutorIds) && Schema::hasTable('dc_elearn_tutor')) {
                $tutorCols = Schema::getColumnListing('dc_elearn_tutor');
                $tutorUpdates = [];
                if (in_array('name', $tutorCols, true)) {
                    $tutorUpdates['name'] = $effectiveBizName;
                }
                if (in_array('about_self', $tutorCols, true) && array_key_exists('business_description', $validated)) {
                    $tutorUpdates['about_self'] = $validated['business_description'];
                }
                if (in_array('expert_in', $tutorCols, true) && !empty($userUpdate['profession'])) {
                    $tutorUpdates['expert_in'] = $userUpdate['profession'];
                }
                if ($newAvatar !== null && in_array('profile', $tutorCols, true)) {
                    $tutorUpdates['profile'] = $newAvatar;
                }
                if (!empty($tutorUpdates)) {
                    DB::table('dc_elearn_tutor')->whereIn('id', $tutorIds)->update($tutorUpdates);
                }
            }

            // Fill missing/placeholder logos on seller's business listings when avatar is set
            if ($newAvatar !== null && Schema::hasTable('business_listings')) {
                BusinessListing::whereIn('seller_id', $relatedIds)
                    ->where(function ($q) {
                        $q->whereNull('logo')
                          ->orWhere('logo', '')
                          ->orWhere('logo', 'like', '%camera_placeholder%');
                    })
                    ->update(['logo' => $newAvatar]);
            }

            DB::commit();

            return redirect()->route('seller.profile')->with('success', 'Your seller profile has been updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Profile update failed. Please try again.');
        }
    }

    /**
     * Resolve existing seller record or create default profile if missing.
     */
    protected function resolveSeller(\App\Models\User $user): \App\Models\Seller
    {
        $seller = SellerLegacyDataService::resolveSellerForUser($user);

        if (!$seller) {
            $seller = \App\Models\Seller::create([
                'user_id'             => $user->id,
                'seller_code'         => 'DC-SELL-' . str_pad($user->id, 6, '0', STR_PAD_LEFT),
                'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
                'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
                'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
                'registration_date'   => now(),
            ]);

            \App\Models\SellerBusinessDetail::create([
                'seller_id'     => $seller->id,
                'business_name' => $user->name . "'s Store",
                'city'          => 'Ahmedabad',
            ]);

            $seller->load(['businessDetail', 'user']);
        }

        return $seller;
    }
}

