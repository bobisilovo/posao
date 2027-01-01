<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Transliteration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee() && $user->institution_id !== null, 403);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = User::query()
            ->where('institution_id', $user->institution_id)
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->whereKeyNot($user->getKey())
            ->orderBy('first_name')
            ->orderBy('last_name');

        $search = trim((string) ($validated['q'] ?? ''));

        if ($search !== '') {
            $variants = Transliteration::searchVariants($search);

            $query->where(function (Builder $query) use ($variants): void {
                foreach ($variants as $variant) {
                    $query->orWhere('first_name', 'like', "%{$variant}%")
                        ->orWhere('last_name', 'like', "%{$variant}%")
                        ->orWhere('email', 'like', "%{$variant}%");
                }
            });
        }

        $employees = $query
            ->limit(25)
            ->get()
            ->map(fn (User $employee): array => [
                'id' => $employee->getKey(),
                'name' => Transliteration::forLocale($employee->full_name),
                'email' => $employee->email,
            ])
            ->values()
            ->all();

        return response()->json(['employees' => $employees]);
    }
}
