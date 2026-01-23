@extends('layouts.legal')

@section('title', 'Privacy Policy')

@section('icon')
<svg class="w-10 h-10 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
</svg>
@endsection

@section('heading', 'Privacy Policy')
@section('subheading', 'How we collect, use, and protect your personal data in compliance with Nigerian laws')

@section('content')
<div class="prose prose-lg dark:prose-invert max-w-none">
    <!-- Last Updated -->
    <div class="bg-linear-to-r from-emerald-50 to-teal-50 dark:from-emerald-900/20 dark:to-teal-900/20 border-l-4 border-emerald-600 p-6 rounded-r-xl mb-10 shadow-sm">
        <div class="flex items-start">
            <div class="shrink-0">
                <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-4">
                <p class="font-bold text-base text-gray-900 dark:text-white mb-2">Last Updated: {{ now()->format('F d, Y') }}</p>
                <p class="text-sm text-gray-700 dark:text-gray-300">This policy complies with NDPR 2019 and Nigeria Data Protection Act (NDPA) 2023</p>
            </div>
        </div>
    </div>

    <!-- Introduction -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-6 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">1</span>
            Introduction
        </h2>
        <p class="text-gray-700 dark:text-gray-300 leading-relaxed mb-4">
            {{ config('app.name') }} ("we," "us," or "our") is committed to protecting your privacy and ensuring the security of your personal data. This Privacy Policy explains how we collect, use, store, and protect your information in compliance with:
        </p>
        <ul class="list-disc list-inside space-y-2 text-gray-700 dark:text-gray-300 ml-4">
            <li>Nigeria Data Protection Regulation (NDPR) 2019</li>
            <li>Nigeria Data Protection Act (NDPA) 2023</li>
            <li>International data protection standards where applicable</li>
        </ul>
    </section>

    <!-- Data Controller -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-6 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">2</span>
            Data Controller Information
        </h2>
        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">Data Controller</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ config('app.name') }}</p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">Contact Email</p>
                    <p class="text-gray-900 dark:text-white font-medium">privacy@tutorsark.com</p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">Data Protection Officer</p>
                    <p class="text-gray-900 dark:text-white font-medium">Available upon request</p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">NITDA Registration</p>
                    <p class="text-gray-900 dark:text-white font-medium">Registered with NITDA</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Personal Data We Collect -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">3</span>
            Personal Data We Collect
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">We collect and process the following categories of personal data with your consent and for legitimate purposes:</p>
        
        <div class="space-y-6">
            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-3">Identity Information</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Full name, date of birth, gender
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        National identification number (where legally required)
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Passport photograph
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Guardian/Parent information (for minors/students)
                    </li>
                </ul>
            </div>

            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-3">Contact Information</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Email address, phone number
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Physical address, postal code
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Emergency contact details
                    </li>
                </ul>
            </div>

            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-3">Academic Information</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Student enrollment details, class information
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Academic performance records, grades, assessments
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Attendance records
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Disciplinary records (if applicable)
                    </li>
                </ul>
            </div>

            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-3">Financial Information</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Fee payment records
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Bank account details (for staff salary payments)
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Transaction history
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- How We Use Data -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">4</span>
            How We Use Your Data
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">We process your personal data for the following lawful purposes:</p>
        
        <div class="grid md:grid-cols-2 gap-4">
            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Educational Management</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Student enrollment & registration</li>
                    <li>• Academic performance tracking</li>
                    <li>• Attendance monitoring</li>
                </ul>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Communication</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Parent-teacher notifications</li>
                    <li>• School announcements</li>
                    <li>• Emergency alerts</li>
                </ul>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Financial Processing</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Fee collection & billing</li>
                    <li>• Payment processing</li>
                    <li>• Financial reporting</li>
                </ul>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0121 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2c1.821 0 3.532.467 5.018 1.288" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Legal Compliance</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Meeting regulatory requirements</li>
                    <li>• Data protection compliance</li>
                    <li>• Record keeping obligations</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Your Rights (NDPR/NDPA) -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">5</span>
            Your Rights Under NDPR/NDPA
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">As a data subject in Nigeria, you have the following rights:</p>
        
        <div class="space-y-3">
            <div class="flex items-start p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-4 shrink-0">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Right to Access</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300">Request access to your personal data we hold</p>
                </div>
            </div>

            <div class="flex items-start p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-4 shrink-0">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Right to Rectification</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300">Correct inaccurate or incomplete data</p>
                </div>
            </div>

            <div class="flex items-start p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-4 shrink-0">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Right to Erasure</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300">Request deletion of your data (subject to legal obligations)</p>
                </div>
            </div>

            <div class="flex items-start p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-4 shrink-0">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Right to Data Portability</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300">Receive your data in a structured, machine-readable format</p>
                </div>
            </div>

            <div class="flex items-start p-4 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mr-4 shrink-0">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Right to Object</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300">Object to certain types of processing</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Data Security -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">6</span>
            Data Security Measures
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">We implement robust technical and organizational measures to protect your data:</p>
        
        <div class="grid md:grid-cols-3 gap-4">
            <div class="text-center p-6 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Encryption</h3>
                <p class="text-sm text-gray-700 dark:text-gray-300">All data encrypted in transit (TLS) and at rest (AES-256)</p>
            </div>

            <div class="text-center p-6 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0121 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2c1.821 0 3.532.467 5.018 1.288" />
                    </svg>
                </div>
                <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Access Controls</h3>
                <p class="text-sm text-gray-700 dark:text-gray-300">Role-based permissions and multi-factor authentication</p>
            </div>

            <div class="text-center p-6 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                    </svg>
                </div>
                <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Regular Backups</h3>
                <p class="text-sm text-gray-700 dark:text-gray-300">Automated daily backups with point-in-time recovery</p>
            </div>
        </div>
    </section>

    <!-- Contact -->
    <section class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">7</span>
            Contact Us
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">If you have questions about this Privacy Policy or wish to exercise your rights:</p>
        
        <div class="bg-linear-to-r from-emerald-50 to-teal-50 dark:from-emerald-900/20 dark:to-teal-900/20 rounded-xl p-6 border border-emerald-200 dark:border-emerald-800/50 shadow-sm">
            <div class="grid md:grid-cols-2 gap-4">
                <div class="flex items-center">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Email</p>
                        <p class="text-gray-900 dark:text-white">privacy@tutorsark.com</p>
                    </div>
                </div>
                <div class="flex items-center">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Phone</p>
                        <p class="text-gray-900 dark:text-white">+2348101300226</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Compliance Badge -->
    <div class="bg-linear-to-r from-emerald-50 to-emerald-100 dark:from-emerald-900/20 dark:to-emerald-900/30 rounded-xl p-6 border border-emerald-200 dark:border-emerald-800 text-center">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 dark:bg-emerald-900/30 rounded-full mb-4">
            <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0121 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2c1.821 0 3.532.467 5.018 1.288" />
            </svg>
        </div>
        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">NDPR & NDPA Compliant</h3>
        <p class="text-gray-700 dark:text-gray-300">
            This privacy policy is compliant with Nigerian Data Protection Regulation (NDPR) 2019 and Nigeria Data Protection Act (NDPA) 2023. We are registered with NITDA and committed to protecting your privacy rights.
        </p>
    </div>
</div>
@endsection
