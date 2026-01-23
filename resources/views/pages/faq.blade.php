@extends('layouts.legal')

@section('title', 'Frequently Asked Questions')

@section('icon')
<svg class="w-10 h-10 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
</svg>
@endsection

@section('heading', 'Frequently Asked Questions')
@section('subheading', 'Find answers to common questions about TutorsArk school management system')

@section('content')
<div class="space-y-8">
    <!-- Info Banner -->
    <div class="bg-linear-to-r from-emerald-50 to-teal-50 dark:from-emerald-900/20 dark:to-teal-900/20 border-l-4 border-emerald-600 p-5 rounded-r-xl shadow-sm">
        <div class="flex items-start">
            <div class="shrink-0">
                <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                    Can't find what you're looking for? <a href="/contact" class="font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 underline decoration-2 underline-offset-2">Contact our support team</a> and we'll be happy to help.
                </p>
            </div>
        </div>
    </div>

    <!-- Getting Started -->
    <div class="space-y-4">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center mb-6">
            <span class="w-10 h-10 bg-linear-to-br from-gray-100 to-gray-50 dark:from-gray-800 dark:to-gray-900 text-gray-700 dark:text-gray-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-gray-100 dark:ring-gray-800">1</span>
            Getting Started
        </h2>
        
        <div class="space-y-4">
            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300" open>
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        What is TutorsArk?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    TutorsArk is a comprehensive school management system designed specifically for Nigerian educational institutions. It streamlines student enrollment, attendance tracking, grade management, fee collection, and parent-teacher communication from a single, intuitive platform. Our multi-tenant architecture ensures each school has its own secure, customized workspace while benefiting from robust, centralized infrastructure that's fully compliant with NDPR and NDPA regulations.
                </div>
            </details>

            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        How do I get started?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    Getting started is simple! Sign up for an account, select your subscription plan, and follow our guided setup wizard. You'll add your school information, create user accounts for staff, and configure essential settings. The entire process takes about 15-20 minutes. Our support team is available via chat, email, or phone to assist you at every step.
                </div>
            </details>

            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                        Do I need technical skills?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    No technical expertise required! TutorsArk is designed with simplicity in mind. If you can use a web browser and basic office software, you can use TutorsArk. We provide video tutorials, comprehensive documentation, and hands-on training sessions to ensure you and your staff are comfortable with all features.
                </div>
            </details>
        </div>
    </div>

    <!-- Features & Functionality -->
    <div class="space-y-4">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center mb-6">
            <span class="w-10 h-10 bg-linear-to-br from-gray-100 to-gray-50 dark:from-gray-800 dark:to-gray-900 text-gray-600 dark:text-gray-400 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-gray-100 dark:ring-gray-800">2</span>
            Features & Functionality
        </h2>
        
        <div class="space-y-4">
            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        What features does TutorsArk offer?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    <p class="mb-3">TutorsArk offers a comprehensive suite of features including:</p>
                    <ul class="list-disc list-inside space-y-2 ml-2">
                        <li>Student enrollment and profile management</li>
                        <li>Automated attendance tracking with reports</li>
                        <li>Grade and result management system</li>
                        <li>Fee collection and payment processing</li>
                        <li>Parent-teacher communication portal</li>
                        <li>Timetable and class scheduling</li>
                        <li>Staff management and payroll</li>
                        <li>Library and resource management</li>
                        <li>Report generation and analytics</li>
                        <li>SMS and email notifications</li>
                    </ul>
                </div>
            </details>

            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        Is TutorsArk mobile-friendly?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    Absolutely! TutorsArk is fully responsive and works seamlessly on smartphones, tablets, and desktops. We also offer dedicated mobile apps for iOS and Android, giving parents, teachers, and students on-the-go access to attendance, grades, notifications, and communication features.
                </div>
            </details>

            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
                        </svg>
                        Can TutorsArk integrate with other systems?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    Yes! TutorsArk integrates with popular payment gateways (Paystack, Flutterwave), SMS providers, email services, and accounting software. We also provide a comprehensive REST API for custom integrations tailored to your school's specific needs.
                </div>
            </details>
        </div>
    </div>

    <!-- Pricing & Plans -->
    <div class="space-y-4">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center mb-6">
            <span class="w-10 h-10 bg-linear-to-br from-gray-100 to-gray-50 dark:from-gray-800 dark:to-gray-900 text-gray-600 dark:text-gray-400 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-gray-100 dark:ring-gray-800">3</span>
            Pricing & Plans
        </h2>
        
        <div class="space-y-4">
            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        How much does TutorsArk cost?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    We offer flexible pricing based on your school's size and needs. Plans are typically priced per student, with monthly and annual billing options. Contact our sales team for a custom quote. We also offer special discounts for non-profit educational institutions and bulk subscriptions.
                </div>
            </details>

            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Is there a free trial?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    Yes! We offer a 14-day free trial with full access to all features. No credit card required. This gives you ample time to explore the platform, import your data, and see how TutorsArk can transform your school's operations before making any commitment.
                </div>
            </details>
        </div>
    </div>

    <!-- Security & Compliance -->
    <div class="space-y-4">
        <h2 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center mb-6">
            <span class="w-10 h-10 bg-linear-to-br from-gray-100 to-gray-50 dark:from-gray-800 dark:to-gray-900 text-gray-700 dark:text-gray-300 rounded-xl flex items-center justify-center text-base font-bold mr-4 shadow-sm ring-2 ring-gray-100 dark:ring-gray-800">4</span>
            Security & Compliance
        </h2>
        
        <div class="space-y-4">
            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        How secure is my school's data?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    <p class="mb-3">Data security is our top priority. TutorsArk implements:</p>
                    <ul class="list-disc list-inside space-y-2 ml-2">
                        <li>Industry-standard SSL/TLS encryption for all data transmission</li>
                        <li>Regular automated backups with point-in-time recovery</li>
                        <li>Secure cloud hosting on certified infrastructure</li>
                        <li>Role-based access controls and audit logs</li>
                        <li>Multi-tenant data isolation architecture</li>
                        <li>Regular security audits and penetration testing</li>
                        <li>Full compliance with NDPR 2019 and NDPA 2023</li>
                    </ul>
                </div>
            </details>

            <details class="group bg-white dark:bg-gray-900 rounded-2xl border-2 border-gray-200 dark:border-gray-700 hover:border-emerald-300 dark:hover:border-emerald-700 hover:shadow-lg transition-all duration-300">
                <summary class="flex items-center justify-between cursor-pointer p-6 font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors text-gray-900 dark:text-white">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0121 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2c1.821 0 3.532.467 5.018 1.288M15 9l-6 6" />
                        </svg>
                        Is TutorsArk NDPR and NDPA compliant?
                    </span>
                    <svg class="w-5 h-5 text-gray-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-gray-600 dark:text-gray-400 leading-relaxed text-base border-t border-gray-100 dark:border-gray-800">
                    Yes! TutorsArk is fully compliant with Nigeria Data Protection Regulation (NDPR) 2019 and the Nigeria Data Protection Act (NDPA) 2023. We are registered with NITDA, implement lawful data processing practices, obtain proper consent for data collection, respect data subject rights, and maintain detailed records of all processing activities. Your school's compliance is our commitment.
                </div>
            </details>
        </div>
    </div>

    <!-- CTA -->
    <div class="mt-16 bg-linear-to-br from-emerald-600 via-emerald-700 to-teal-600 rounded-3xl p-12 text-center text-white shadow-2xl">
        <div class="max-w-3xl mx-auto">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/20 backdrop-blur-sm rounded-2xl mb-6">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="text-3xl md:text-4xl font-bold mb-4">Still have questions?</h3>
            <p class="text-emerald-100 text-lg mb-8 leading-relaxed">
                Can't find the answer you're looking for? Our friendly support team is ready to help you every step of the way.
            </p>
            <a href="/contact" class="inline-flex items-center px-8 py-4 bg-white text-emerald-700 font-bold rounded-xl shadow-2xl hover:shadow-emerald-900/20 transition-all hover:-translate-y-1 hover:scale-105">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                Contact Support Team
            </a>
        </div>
    </div>
</div>
@endsection
