<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Checklist de un evento.
 */
class EventTaskController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $event->tasks()->create($request->validate(['name' => ['required', 'string', 'max:255']], [], ['name' => 'tarea']));

        return back();
    }

    public function update(Request $request, Event $event, EventTask $task): RedirectResponse
    {
        $task->update($request->validate(['status' => ['required', Rule::in(array_keys(EventTask::STATUSES))]], [], ['status' => 'estado']));

        return back();
    }

    public function destroy(Event $event, EventTask $task): RedirectResponse
    {
        $task->delete();

        return back();
    }
}
