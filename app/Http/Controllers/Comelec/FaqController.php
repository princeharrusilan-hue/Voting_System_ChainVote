<?php

namespace App\Http\Controllers\Comelec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comelec\FaqRequest;
use App\Models\Election;
use App\Models\Faq;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        Gate::authorize('manage-chatbot');

        return view('comelec.faqs.index', ['faqs' => Faq::with('election')->orderBy('sort_order')->orderBy('id')->paginate(20)]);
    }

    public function create(): View
    {
        Gate::authorize('manage-chatbot');

        return view('comelec.faqs.form', ['faq' => new Faq(['is_published' => true]), 'elections' => Election::real()->latest('start_at')->get()]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        $faq = Faq::create($request->validated() + ['is_published' => $request->boolean('is_published'), 'created_by' => $request->user()->id]);
        $this->audit->log('faq.created', $faq, $faq->question);

        return redirect()->route('comelec.faqs.index')->with('status', 'FAQ added.');
    }

    public function edit(Faq $faq): View
    {
        Gate::authorize('manage-chatbot');

        return view('comelec.faqs.form', ['faq' => $faq, 'elections' => Election::real()->latest('start_at')->get()]);
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $faq->update($request->validated() + ['is_published' => $request->boolean('is_published')]);
        $this->audit->log('faq.updated', $faq, $faq->question);

        return redirect()->route('comelec.faqs.index')->with('status', 'FAQ updated.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        Gate::authorize('manage-chatbot');

        $this->audit->log('faq.deleted', $faq, $faq->question);
        $faq->delete();

        return back()->with('status', 'FAQ deleted.');
    }
}
