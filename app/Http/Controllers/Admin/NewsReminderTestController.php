<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TestNewsReminderRequest;
use App\Support\NewsRotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class NewsReminderTestController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(TestNewsReminderRequest $request, NewsRotation $rotation): RedirectResponse
    {
        $exitCode = Artisan::call('news:send-volunteer-reminders', [
            '--test-date' => $rotation->date()->toDateString(),
            '--email' => $request->validated('email'),
            '--no-interaction' => true,
        ]);
        $message = trim(Artisan::output());

        if ($exitCode !== 0) {
            return to_route('admin.news.index')->withErrors(['reminder' => $message]);
        }

        return to_route('admin.news.index')->with('success', $message);
    }
}
