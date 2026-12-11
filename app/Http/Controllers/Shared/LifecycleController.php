<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/**
 * One endpoint for every lifecycle transition offered in the interface.
 * The permission comes from the model's state machine; records are resolved
 * through the tenant scope, so another school's record is a 404.
 */
class LifecycleController extends Controller
{
    private const TYPES = ['academic_year', 'academic_period', 'student', 'staff', 'exam_session', 'invoice', 'notification_delivery'];

    public function __invoke(Request $request, string $type, int $id)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $class = Relation::getMorphedModel($type);
        abort_unless($class && in_array(HasLifecycle::class, class_uses_recursive($class), true), 404);

        $model = $class::findOrFail($id);
        $data = $request->validate(['to' => ['required', 'string', 'max:30'], 'reason' => ['nullable', 'string', 'max:1000']]);

        $permission = $model->canTransitionTo($data['to']) ? $model->transitionPermission($data['to']) : null;
        abort_if($permission === null, 403);
        abort_unless($request->user()->can($permission), 403);

        $model->transitionTo($data['to'], $data['reason'] ?? null);

        return back()->with('success', __('Status changed to ":status".', ['status' => $class::statusLabel($data['to'])]));
    }
}
