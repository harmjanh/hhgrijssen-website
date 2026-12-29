<?php

namespace App\Http\Controllers;

use App\Filament\Resources\ServiceResource;
use App\Services\YouTubeService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class YouTubeOAuthController extends Controller
{
    public function redirect(Request $request, YouTubeService $youtube): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $state = Str::random(40);
        $request->session()->put('youtube_oauth_state', $state);

        return redirect()->away($youtube->getAuthorizationUrl($state));
    }

    public function callback(Request $request, YouTubeService $youtube): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        // Voorkomt dat iemand anders een beheerder een vreemd account laat koppelen
        $state = $request->session()->pull('youtube_oauth_state');
        abort_unless($state && hash_equals($state, (string) $request->query('state')), 403);

        if (! $request->filled('code')) {
            return $this->finish(false, 'De koppeling is geannuleerd.');
        }

        try {
            $youtube->completeOAuthFlow((string) $request->query('code'));
        } catch (\Exception $e) {
            report($e);

            return $this->finish(false, $e->getMessage());
        }

        return $this->finish(true, 'De site kan nu uitzendingen aanmaken en aanpassen.');
    }

    private function finish(bool $success, string $message): RedirectResponse
    {
        Notification::make()
            ->title($success ? 'YouTube is gekoppeld' : 'YouTube koppelen is mislukt')
            ->body($message)
            ->status($success ? 'success' : 'danger')
            ->send();

        return redirect(ServiceResource::getUrl('index', panel: 'admin'));
    }
}
