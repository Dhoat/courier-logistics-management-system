<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ContactService;
use App\Services\FranchiseService;
use App\Services\CareerService;

class WebController extends Controller
{
    public function home()
    {
        return view('public.home');
    }

    public function about()
    {
        return view('public.about');
    }

    public function services()
    {
        return view('public.services');
    }

    public function network()
    {
        return view('public.network');
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function storeContact(Request $request, ContactService $service)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        $service->storeMessage($validated);

        return back()->with('success', 'Your message has been sent successfully. We will get back to you shortly.');
    }

    public function franchise()
    {
        return view('public.franchise');
    }

    public function storeFranchise(Request $request, FranchiseService $service)
    {
        $validated = $request->validate([
            'applicant_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'investment_budget' => 'nullable|numeric',
            'additional_info' => 'nullable|string',
        ]);

        $service->storeApplication($validated);

        return back()->with('success', 'Franchise application submitted successfully. Our team will contact you.');
    }

    public function careers()
    {
        return view('public.careers');
    }

    public function storeCareer(Request $request, CareerService $service)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'position_applied' => 'required|string|max:100',
            'cover_letter' => 'nullable|string',
            'resume' => 'required|file|mimes:pdf,doc,docx|max:5120', // Max 5MB
        ]);

        $service->storeApplication($validated, $request->file('resume'));

        return back()->with('success', 'Your application has been received successfully.');
    }

    public function privacy()
    {
        return view('public.privacy');
    }

    public function terms()
    {
        return view('public.terms');
    }
}
