<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfileChangeRequest;
use App\Services\AccountService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Corrections students ask for on their official record, and new student cards. */
class AccountRequestController extends Controller
{
    public function index(Request $request)
    {
        AccountService::ready();

        return Inertia::render('Admin/UserManagementModule/ProfileRequests', [
            'open' => $request->integer('open') ?: null,
            'rows' => ProfileChangeRequest::with(['user:id,name,name_kh,student_code,avatar', 'reviewer:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->limit(300)->get()->filter(fn ($r) => $r->user)->map(fn ($r) => [
                    'id' => $r->id, 'field' => $r->field_name, 'state' => $r->status, 'reason' => $r->reason, 'answer' => $r->admin_notes,
                    'from' => AccountService::shown($r->field_name, $r->old_value), 'to' => AccountService::shown($r->field_name, $r->new_value),
                    'student' => ['km' => $r->user->name_kh ?: $r->user->name, 'en' => $r->user->name], 'code' => $r->user->student_code, 'photo' => $r->user->avatar_url,
                    'at' => $r->created_at?->toIso8601String(), 'decided_at' => $r->reviewed_at?->toIso8601String(), 'by' => $r->reviewer?->name,
                ])->values(),
        ]);
    }

    public function decide(Request $request, ProfileChangeRequest $asked, AccountService $account)
    {
        $data = $request->validate([
            'approve' => ['required', 'boolean'],
            'answer' => [$request->boolean('approve') ? 'nullable' : 'required', 'string', 'max:500'],
        ], ['answer.*' => 'សូមសរសេរមូលហេតុ ដើម្បីឲ្យនិស្សិតដឹង។ (Write the reason, so the student knows it.)']);
        $account->decide($asked, $request->user(), (bool) $data['approve'], trim((string) ($data['answer'] ?? '')) ?: null);

        return back()->with('success', $data['approve'] ? 'បានកែព័ត៌មាន ហើយជូនដំណឹងនិស្សិត។ (The record is corrected and the student is notified.)' : 'បានបដិសេធ ហើយជូនដំណឹងនិស្សិត។ (Refused, and the student is notified.)');
    }
}
