@extends('layouts.legal')

@section('title', 'Terms of Service')

@section('icon')
<svg class="w-10 h-10 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>
@endsection

@section('heading', 'Terms of Service')
@section('subheading', 'Please read these terms carefully before using our platform')

@section('content')
<div class="prose prose-lg dark:prose-invert max-w-none">
    <!-- Last Updated -->
    <div class="bg-linear-to-r from-gray-50 to-gray-100 dark:from-gray-900/50 dark:to-gray-800/50 border-l-4 border-gray-400 p-6 rounded-r-xl mb-10 shadow-sm">
        <div class="flex items-start">
            <div class="shrink-0">
                <svg class="w-6 h-6 text-gray-600 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-4">
                <p class="font-bold text-base text-gray-900 dark:text-white mb-2">Effective Date: {{ now()->format('F d, Y') }}</p>
                <p class="text-sm text-gray-700 dark:text-gray-300">By accessing or using {{ config('app.name') }}, you agree to be bound by these Terms of Service</p>
            </div>
        </div>
    </div>

    <!-- Section 1: Acceptance -->
    <section class="mb-12">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-6 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">1</span>
            Acceptance of Terms
        </h2>
        <p class="text-gray-700 dark:text-gray-300 leading-relaxed mb-4">
            By accessing and using {{ config('app.name') }} ("the Service," "Platform," or "System"), you accept and agree to be bound by the terms and provisions of this agreement. If you do not agree to these Terms of Service, please do not use the Service.
        </p>
        <div class="bg-linear-to-r from-emerald-50 to-teal-50 dark:from-emerald-900/20 dark:to-teal-900/20 rounded-xl p-5 border border-emerald-200 dark:border-emerald-800/50 shadow-sm">
            <p class="text-sm font-medium text-gray-900 dark:text-gray-100 flex items-center">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
                These terms apply to all users including schools, administrators, teachers, students, and parents.
            </p>
        </div>
    </section>

    <!-- Section 2: Service Description -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">2</span>
            Service Description
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">{{ config('app.name') }} is a comprehensive school management platform that provides:</p>
        
        <div class="grid md:grid-cols-2 gap-4 mb-4">
            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-5 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Student Management</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Enrollment & registration</li>
                    <li>• Attendance tracking</li>
                    <li>• Performance monitoring</li>
                    <li>• Parent communication</li>
                </ul>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-5 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Academic Management</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Curriculum planning</li>
                    <li>• Grade management</li>
                    <li>• Assignment tracking</li>
                    <li>• Report generation</li>
                </ul>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-5 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Financial Management</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Fee collection</li>
                    <li>• Payment processing</li>
                    <li>• Invoice generation</li>
                    <li>• Financial reporting</li>
                </ul>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-5 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Administrative Tools</h3>
                </div>
                <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
                    <li>• Staff management</li>
                    <li>• Timetable scheduling</li>
                    <li>• Resource allocation</li>
                    <li>• Multi-tenant architecture</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section 3: User Obligations -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">3</span>
            User Obligations
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">As a user of the Service, you agree to:</p>
        
        <div class="space-y-4">
            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Account Security</h3>
                <ul class="space-y-1 text-gray-700 dark:text-gray-300">
                    <li>• Maintain the confidentiality of your login credentials</li>
                    <li>• Notify us immediately of any unauthorized access</li>
                    <li>• Use strong, unique passwords</li>
                    <li>• Not share your account with others</li>
                </ul>
            </div>

            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Acceptable Use</h3>
                <ul class="space-y-1 text-gray-700 dark:text-gray-300">
                    <li>• Use the Service only for lawful purposes</li>
                    <li>• Not attempt to gain unauthorized access</li>
                    <li>• Not upload malicious code or viruses</li>
                    <li>• Respect the privacy of other users</li>
                    <li>• Not engage in activity that disrupts the Service</li>
                </ul>
            </div>

            <div class="border-l-4 border-emerald-600 pl-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Data Accuracy</h3>
                <ul class="space-y-1 text-gray-700 dark:text-gray-300">
                    <li>• Provide accurate and current information</li>
                    <li>• Update your information promptly when it changes</li>
                    <li>• Ensure student information is accurate and authorized</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section 4: Subscription & Payment -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">4</span>
            Subscription and Payment Terms
        </h2>
        
        <div class="space-y-4">
            <div class="bg-linear-to-r from-gray-50 to-gray-100 dark:from-gray-800/50 dark:to-gray-700/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Subscription Plans</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li>• Subscriptions are billed monthly or annually</li>
                    <li>• Prices are displayed in Nigerian Naira (₦)</li>
                    <li>• All fees are exclusive of applicable taxes</li>
                    <li>• Payment is due in advance for each billing cycle</li>
                </ul>
            </div>

            <div class="bg-linear-to-r from-gray-50 to-gray-100 dark:from-gray-800/50 dark:to-gray-700/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Refund Policy</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li>• Refunds available within 14 days of initial subscription</li>
                    <li>• No refunds for mid-cycle cancellations</li>
                    <li>• Service access continues until end of paid period</li>
                    <li>• Refund requests must be submitted via email</li>
                </ul>
            </div>

            <div class="bg-linear-to-r from-gray-50 to-gray-100 dark:from-gray-800/50 dark:to-gray-700/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Cancellation</h3>
                <ul class="space-y-2 text-gray-700 dark:text-gray-300">
                    <li>• You may cancel your subscription at any time</li>
                    <li>• Cancellation takes effect at end of current billing cycle</li>
                    <li>• Data export available for 30 days after cancellation</li>
                    <li>• We may delete your data 90 days after cancellation</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section 5: Data Protection -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">5</span>
            Data Protection and Privacy
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-4">
            We are committed to protecting your personal data in accordance with Nigerian data protection laws, including NDPR 2019 and the Nigeria Data Protection Act 2023.
        </p>
        
        <div class="bg-linear-to-r from-gray-50 to-gray-100 dark:from-gray-800/50 dark:to-gray-700/50 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <h3 class="font-semibold text-gray-900 dark:text-white mb-4">Key Privacy Commitments:</h3>
            <div class="grid md:grid-cols-2 gap-3">
                <div class="flex items-center text-gray-700 dark:text-gray-300">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    Secure data encryption
                </div>
                <div class="flex items-center text-gray-700 dark:text-gray-300">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    Regular security audits
                </div>
                <div class="flex items-center text-gray-700 dark:text-gray-300">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    NDPR/NDPA compliance
                </div>
                <div class="flex items-center text-gray-700 dark:text-gray-300">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-2 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    Data breach notification
                </div>
            </div>
            <p class="text-sm text-gray-700 dark:text-gray-300 mt-4">
                For detailed information, please review our <a href="/privacy-policy" class="text-emerald-600 dark:text-emerald-400 font-semibold hover:underline">Privacy Policy</a>.
            </p>
        </div>
    </section>

    <!-- Section 6: Limitation of Liability -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">6</span>
            Limitation of Liability
        </h2>
        <div class="bg-linear-to-r from-gray-50 to-gray-100 dark:from-gray-900/50 dark:to-gray-800/50 border-l-4 border-gray-400 p-6 rounded-r-xl mb-4 shadow-sm">
            <p class="font-semibold text-gray-900 dark:text-white mb-2">IMPORTANT: Please read this section carefully.</p>
            <p class="text-gray-700 dark:text-gray-300 text-sm">
                To the maximum extent permitted by applicable law, {{ config('app.name') }} shall not be liable for any indirect, incidental, special, consequential, or punitive damages, including loss of profits, data, use, goodwill, or other intangible losses.
            </p>
        </div>
    </section>

    <!-- Section 7: Governing Law -->
    <section class="mb-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">7</span>
            Governing Law
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-4">
            These Terms shall be governed by and construed in accordance with the laws of the Federal Republic of Nigeria, without regard to its conflict of law provisions.
        </p>
        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-4 border border-gray-200 dark:border-gray-700">
            <p class="text-sm text-gray-700 dark:text-gray-300">
                <svg class="w-5 h-5 text-gray-600 dark:text-gray-400 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                </svg>
                Any disputes arising from these Terms will be subject to the exclusive jurisdiction of the courts of Nigeria.
            </p>
        </div>
    </section>

    <!-- Contact -->
    <section class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
            <span class="w-10 h-10 bg-linear-to-br from-emerald-100 to-emerald-50 dark:from-emerald-900/30 dark:to-emerald-800/20 text-emerald-700 dark:text-emerald-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-emerald-100 dark:ring-emerald-900/20">8</span>
            Contact Information
        </h2>
        <p class="text-gray-700 dark:text-gray-300 mb-6">If you have questions about these Terms of Service, please contact us:</p>
        
        <div class="grid md:grid-cols-3 gap-4">
            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 text-center border border-gray-200 dark:border-gray-700">
                <div class="w-12 h-12 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">Email</p>
                <p class="text-gray-900 dark:text-white font-medium">legal@tutorsark.com</p>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 text-center border border-gray-200 dark:border-gray-700">
                <div class="w-12 h-12 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">Phone</p>
                <p class="text-gray-900 dark:text-white font-medium">+2348101300226</p>
            </div>

            <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-6 text-center border border-gray-200 dark:border-gray-700">
                <div class="w-12 h-12 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-1">Address</p>
                <p class="text-gray-900 dark:text-white font-medium">Abuja, Nigeria.</p>
            </div>
        </div>
    </section>

    <!-- Acceptance Confirmation -->
    <div class="bg-linear-to-r from-emerald-600 to-emerald-700 rounded-2xl p-6 text-center text-white">
        <svg class="w-12 h-12 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="text-emerald-100">
            By using {{ config('app.name') }}, you acknowledge that you have read, understood, and agree to be bound by these Terms of Service.
        </p>
    </div>
</div>
@endsection
