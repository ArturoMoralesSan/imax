<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPartner;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Partners de un evento: logo y enlace.
 */
class EventPartnerController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $event->partners()->create($this->data($request, true));
        Toast::success('Partner agregado.');

        return back();
    }

    public function update(Request $request, Event $event, EventPartner $partner): RedirectResponse
    {
        $data = $this->data($request, false);
        $previous = isset($data['logo']) ? $partner->logoFile() : null;
        $partner->update($data);

        if ($previous) {
            File::delete($previous);
        }

        Toast::success('Partner actualizado.');

        return back();
    }

    public function destroy(Event $event, EventPartner $partner): RedirectResponse
    {
        $logo = $partner->logoFile();
        $partner->delete();

        if ($logo) {
            File::delete($logo);
        }

        Toast::success('Partner eliminado.');

        return back();
    }

    public function logo(Event $event, EventPartner $partner): BinaryFileResponse
    {
        $file = $partner->logoFile();
        abort_unless($file, 404);

        return response()->file($file);
    }

    private function data(Request $request, bool $new): array
    {
        // Se acepta "empresa.com": sin https:// el navegador lo abriría como una ruta de este sitio.
        $url = $request->input('url');

        if (is_string($url) && $url !== '' && ! preg_match('#^[a-z][a-z\d+.-]*:#i', $url)) {
            $request->merge(['url' => "https://{$url}"]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'logo' => [Rule::requiredIf($new), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [], ['name' => 'nombre', 'url' => 'enlace', 'logo' => 'logo']);

        unset($data['logo']);

        if ($request->hasFile('logo')) {
            // move() y no store(): igual que los carteles, el servidor no permite usar storage.
            $file = $request->file('logo');
            $data['logo'] = Str::random(40).'.'.$file->extension();
            $file->move(config('imax.events_path'), $data['logo']);
        }

        return $data;
    }
}
