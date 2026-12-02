<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Str;
use App\Services\QueryFilterService;
use Yajra\DataTables\Facades\DataTables;
use App\Models\User;

class CandidateController extends Controller
{
     protected $filterService;

    public function __construct(QueryFilterService $filterService)
    {
        $this->filterService = $filterService;
    }

    public function index(Request $request)
    {

        $roleName = 'Candidates';
        if ($request->ajax()) {
            $roleName = 'Candidates';
            $role = Role::where('name', $roleName)->first();
            $query = $role->users()->getQuery()->orderByDesc('users.id');
            return DataTables::of($query)
                ->filter(function ($q) use ($request) {
                    $this->filterService->handle($request, $q);
                })
                ->addColumn('name', function ($row) {
                    return "<span class='nameTexts'>{$row->name}</span><br>{$row->email}";
                })
                 ->addColumn('experience_type', function ($row) {
                    return $row->total_experience;
                })
                ->addColumn('skills.name', function ($row) {
                    return $row->skill_name ? $row->skill_name : 'N/A';
                })
                ->addColumn('employments.job_title', function ($row) {
                    return $row->job_title ? $row->job_title  : 'N/A';
                })
                ->addColumn('employments.company_name', function ($row) {
                    return $row->currentEmployment->first() ? $row->currentEmployment->first()->company_name : 'N/A';
                })
                ->addColumn('action', function ($row) {
                    return $this->hotToggleButton($row) . '
                        <a class="btn btn-outline-warning btn-sm mx-2" href="' . route('admin.candidates.edit', $row->id) . '">
                            <i class="ri-edit-box-line"></i>
                        </a>
                        <button type="button"
                                class="btn btn-outline-danger btn-sm delete-button"
                                data-url="' . route('admin.candidates.destroy', $row->id) . '"
                                data-table="dataTable">
                            <i class="ri-delete-bin-line"></i>
                        </button>
                    ';
                })

                ->addIndexColumn()
                 ->rawColumns(['name', 'action','experience_type'])
                ->make(true);
        }

        return view('admin.candidates.index', compact('roleName'));
    }

    /**
     * Hot listed candidates: quick call / WhatsApp / SMS / email.
     */
    public function hotList(Request $request)
    {
        if ($request->ajax()) {
            $query = User::role('Candidates')->hot()->with('skills')->orderByDesc('hot_listed_at');

            return DataTables::of($query)
                ->filter(function ($q) use ($request) {
                    $this->filterService->handle($request, $q);
                })
                ->addColumn('name', function ($row) {
                    return '<span class="nameTexts">' . e($row->name) . '</span><br>' . e($row->email);
                })
                ->addColumn('skills.name', function ($row) {
                    return e($row->skill_name ?: 'N/A');
                })
                ->editColumn('mobile_number', function ($row) {
                    return e($row->mobile_number ?: 'N/A');
                })
                ->editColumn('hot_listed_at', function ($row) {
                    return $row->hot_listed_at ? $row->hot_listed_at->format('d M Y, h:i A') : 'N/A';
                })
                ->addColumn('action', function ($row) {
                    return self::contactButtons($row) . $this->hotToggleButton($row) . '
                        <a class="btn btn-outline-warning btn-sm mx-1" href="' . route('admin.candidates.edit', $row->id) . '" title="Edit">
                            <i class="ri-edit-box-line"></i>
                        </a>';
                })
                ->addIndexColumn()
                ->rawColumns(['name', 'action'])
                ->make(true);
        }

        $roleName = 'Hot List Candidates';
        $phones = User::role('Candidates')->hot()->whereNotNull('mobile_number')
            ->where('mobile_number', '!=', '')->pluck('mobile_number');

        return view('admin.candidates.hot-list', compact('roleName', 'phones'));
    }

    public function toggleHot($id)
    {
        $user = User::role('Candidates')->find($id);
        if (!$user) {
            return response()->json(['message' => 'Candidate not found.'], 404);
        }

        $isHot = !$user->is_hot;
        $user->forceFill([
            'is_hot'        => $isHot,
            'hot_listed_at' => $isHot ? now() : null,
            'hot_listed_by' => $isHot ? auth()->id() : null,
        ])->save();

        return response()->json([
            'is_hot'  => $isHot,
            'message' => $isHot ? 'Candidate added to hot list.' : 'Candidate removed from hot list.',
        ]);
    }

    /**
     * Call / WhatsApp / SMS / Email buttons for a candidate (also used on the dashboard).
     */
    public static function contactButtons(User $row): string
    {
        $html = '';
        if ($row->mobile_number) {
            $tel = e(preg_replace('/[^\d+]/', '', $row->mobile_number));
            $wa  = e($row->whatsapp_number);
            $html .= '<a class="btn btn-outline-primary btn-sm me-1" href="tel:' . $tel . '" title="Call"><i class="ri-phone-line"></i></a>';
            $html .= '<a class="btn btn-outline-success btn-sm me-1" href="https://wa.me/' . $wa . '" target="_blank" rel="noopener" title="WhatsApp"><i class="ri-whatsapp-line"></i></a>';
            $html .= '<a class="btn btn-outline-secondary btn-sm me-1" href="sms:' . $tel . '" title="SMS"><i class="ri-message-2-line"></i></a>';
        }
        if ($row->email) {
            $html .= '<a class="btn btn-outline-info btn-sm me-1" href="mailto:' . e($row->email) . '" title="Email"><i class="ri-mail-line"></i></a>';
        }
        return $html ?: 'N/A';
    }

    private function hotToggleButton(User $row): string
    {
        $cls   = $row->is_hot ? 'btn-danger' : 'btn-outline-danger';
        $title = $row->is_hot ? 'Remove from hot list' : 'Add to hot list';
        return '<button type="button" class="btn ' . $cls . ' btn-sm hot-toggle-button" title="' . $title . '"
                    data-url="' . route('admin.candidates.toggle-hot', $row->id) . '" data-table="dataTable">
                    <i class="ri-fire-line"></i>
                </button>';
    }

    public function edit($id)
    {
        $user = User::find($id);
        return view('admin.candidates.edit',compact('user'));
    }

    public function destroy($id)
    {
        $User = User::find($id);
        if (!$User) {
            return response()->json(['message' => 'User not found.'], 404);
        }
        $User->delete();
        return response()->json(['message' => 'User deleted successfully.']);
    }
}
