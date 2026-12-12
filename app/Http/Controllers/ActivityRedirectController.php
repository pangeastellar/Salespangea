<?php

namespace App\Http\Controllers;

use App\Models\Activity;

class ActivityRedirectController extends Controller
{
    public function __invoke(Activity $activity)
    {
        $this->authorize('view', $activity);

        if ($activity->lead_id) {
            return redirect()->route('leads.edit', ['record' => $activity->lead_id, 'tab' => 'timeline']);
        }

        if ($activity->opportunity_id) {
            return redirect()->route('opportunities.edit', $activity->opportunity_id);
        }

        abort(404);
    }
}
