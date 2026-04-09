<template>
    <Head title="Apply for Admission" />

    <div class="min-h-screen bg-linear-to-br from-slate-50 via-background to-primary/5 dark:from-slate-950 dark:via-background dark:to-primary/10">
        <!-- Success Screen -->
        <div v-if="flash.success" class="flex min-h-screen items-center justify-center px-4 py-16">
            <div class="w-full max-w-lg text-center">
                <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                    <CheckCircle2 class="h-10 w-10 text-green-600 dark:text-green-400" />
                </div>
                <h1 class="text-3xl font-bold tracking-tight">Application Submitted!</h1>
                <p class="mt-4 text-muted-foreground">{{ flash.success }}</p>
                <div v-if="flash.reference_code" class="mt-4 flex items-center justify-center gap-3 rounded-xl border-2 border-dashed border-primary/30 bg-primary/5 px-6 py-4">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Your Reference Code</p>
                        <p class="mt-1 font-mono text-2xl font-bold tracking-wider text-primary">{{ flash.reference_code }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Please save this — you'll need it to track your application.</p>
                    </div>
                </div>
                <div class="mt-8 rounded-xl border bg-card p-6 shadow-sm text-left space-y-3">
                    <p class="text-sm font-medium text-muted-foreground">What happens next?</p>
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">1</div>
                        <p class="text-sm">Our admissions team will review your application within 3–5 working days.</p>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">2</div>
                        <p class="text-sm">You'll receive a notification via email or phone once a decision has been made.</p>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">3</div>
                        <p class="text-sm">Keep your reference code safe — you may need it for further correspondence.</p>
                    </div>
                </div>
                
                <div class="flex justify-between items-center mt-4">
                    <button
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow hover:bg-primary/90 transition-colors"
                        @click="startNewApplication"
                    >
                        <Plus class="h-4 w-4" /> Submit Another Application
                    </button>
                    <a
                        :href="track.url()"
                        class="inline-flex items-center gap-2 rounded-lg border border-border px-6 py-2.5 text-sm font-medium text-foreground hover:bg-muted/70 transition-colors"
                    >
                        <Search class="h-4 w-4" /> Track Your Application
                    </a>
                </div>
            </div>
        </div>

        <!-- Application Form -->
        <template v-else>
            <!-- Header -->
            <header class="sticky top-0 z-30 border-b bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/80">
                <div class="mx-auto max-w-5xl px-4 py-4 sm:px-6">
                    <div class="flex flex-col items-start gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                                <GraduationCap class="h-5 w-5 text-primary" />
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-widest text-muted-foreground">{{ school?.name ?? 'TutorsArk' }}</p>
                                <h1 class="text-lg font-bold leading-tight">Admission Application</h1>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-full border bg-muted px-4 py-1.5 text-sm font-medium text-muted-foreground">
                            Step {{ currentStep }} of {{ totalSteps }}
                        </div>
                    </div>

                    <!-- Step Progress -->
                    <div class="mt-4 flex items-center gap-2">
                        <template v-for="(step, idx) in steps" :key="step.id">
                            <button
                                type="button"
                                class="flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition-all"
                                :class="[
                                    currentStep === idx + 1
                                        ? 'bg-primary text-primary-foreground shadow'
                                        : idx + 1 < currentStep
                                            ? 'bg-primary/15 text-primary cursor-pointer hover:bg-primary/25'
                                            : 'bg-muted text-muted-foreground cursor-default',
                                ]"
                                :disabled="idx + 1 > currentStep"
                                @click="idx + 1 < currentStep ? goToStep(idx + 1) : null"
                            >
                                <component :is="step.icon" class="h-3.5 w-3.5" />
                                <span class="hidden sm:inline">{{ step.title }}</span>
                            </button>
                            <div
                                v-if="idx < steps.length - 1"
                                class="h-px flex-1 transition-all"
                                :class="idx + 1 < currentStep ? 'bg-primary/40' : 'bg-border'"
                            />
                        </template>
                    </div>
                </div>
            </header>

            <!-- Form Body -->
            <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
                <form @submit.prevent="submitForm">
                    <!-- Step 1: Personal Information -->
                    <div v-show="currentStep === 1" class="space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold tracking-tight">Personal Information</h2>
                            <p class="mt-1 text-muted-foreground">Tell us about the applicant.</p>
                        </div>

                        <div class="rounded-xl border bg-card p-6 shadow-sm space-y-5">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="first_name">First Name <span class="text-destructive">*</span></Label>
                                    <Input id="first_name" v-model="form.first_name" placeholder="e.g. John" :class="{ 'border-destructive': form.errors.first_name }" />
                                    <p v-if="form.errors.first_name" class="text-sm text-destructive">{{ form.errors.first_name }}</p>
                                </div>
                                <div class="space-y-2">
                                    <Label for="last_name">Last Name <span class="text-destructive">*</span></Label>
                                    <Input id="last_name" v-model="form.last_name" placeholder="e.g. Doe" :class="{ 'border-destructive': form.errors.last_name }" />
                                    <p v-if="form.errors.last_name" class="text-sm text-destructive">{{ form.errors.last_name }}</p>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="email">Email Address <span class="text-destructive">*</span></Label>
                                    <Input id="email" v-model="form.email" type="email" placeholder="john.doe@email.com" :class="{ 'border-destructive': form.errors.email }" />
                                    <p v-if="form.errors.email" class="text-sm text-destructive">{{ form.errors.email }}</p>
                                </div>
                                <div class="space-y-2">
                                    <Label for="phone">Phone Number <span class="text-destructive">*</span></Label>
                                    <Input id="phone" v-model="form.phone" type="tel" placeholder="+234 800 000 0000" :class="{ 'border-destructive': form.errors.phone }" />
                                    <p v-if="form.errors.phone" class="text-sm text-destructive">{{ form.errors.phone }}</p>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="gender">Gender <span class="text-destructive">*</span></Label>
                                    <Select v-model="form.gender">
                                        <SelectTrigger id="gender" :class="{ 'border-destructive': form.errors.gender }"><SelectValue placeholder="Select gender" /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p v-if="form.errors.gender" class="text-sm text-destructive">{{ form.errors.gender }}</p>
                                </div>
                                <div class="space-y-2">
                                    <Label for="date_of_birth">Date of Birth <span class="text-destructive">*</span></Label>
                                    <Input id="date_of_birth" v-model="form.date_of_birth" type="date" :class="{ 'border-destructive': form.errors.date_of_birth }" />
                                    <p v-if="form.errors.date_of_birth" class="text-sm text-destructive">{{ form.errors.date_of_birth }}</p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label for="nationality">Nationality <span class="text-destructive">*</span></Label>
                                <Input id="nationality" v-model="form.nationality" placeholder="e.g. Nigerian" :class="{ 'border-destructive': form.errors.nationality }" />
                                <p v-if="form.errors.nationality" class="text-sm text-destructive">{{ form.errors.nationality }}</p>
                            </div>
                        </div>

                        <!-- Tip card -->
                        <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
                            <Info class="mt-0.5 h-4 w-4 shrink-0" />
                            <p>Use a unique email address for each student — this will be used to create their student account.</p>
                        </div>
                    </div>

                    <!-- Step 2: Academic Details -->
                    <div v-show="currentStep === 2" class="space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold tracking-tight">Academic Details</h2>
                            <p class="mt-1 text-muted-foreground">Which class and session is the applicant applying for?</p>
                        </div>

                        <div class="rounded-xl border bg-card p-6 shadow-sm space-y-5">
                            <div class="space-y-2">
                                <Label for="class_id">Applying For Class <span class="text-destructive">*</span></Label>
                                <Select v-model="form.class_id">
                                    <SelectTrigger id="class_id" :class="{ 'border-destructive': form.errors.class_id }"><SelectValue placeholder="Select a class" /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="c in schoolClasses" :key="c.id" :value="String(c.id)">
                                            {{ c.name }} ({{ c.code }})
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.class_id" class="text-sm text-destructive">{{ form.errors.class_id }}</p>
                            </div>

                            <div class="space-y-2">
                                <Label for="academic_session_id">Academic Session <span class="text-destructive">*</span></Label>
                                <Select v-model="form.academic_session_id">
                                    <SelectTrigger id="academic_session_id" :class="{ 'border-destructive': form.errors.academic_session_id }"><SelectValue placeholder="Select session" /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="s in academicSessions" :key="s.id" :value="String(s.id)">
                                            {{ s.name }} ({{ s.year }})
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.academic_session_id" class="text-sm text-destructive">{{ form.errors.academic_session_id }}</p>
                            </div>

                            <Separator />

                            <div class="space-y-1">
                                <h3 class="text-sm font-semibold">Previous School <span class="text-muted-foreground font-normal">(optional)</span></h3>
                                <p class="text-xs text-muted-foreground">Information about the school the applicant last attended.</p>
                            </div>

                            <div class="space-y-2">
                                <Label for="previous_school_name">Previous School Name</Label>
                                <Input id="previous_school_name" v-model="form.previous_school_name" placeholder="e.g. Sunshine Primary School" />
                            </div>

                            <div class="space-y-2">
                                <Label for="previous_class">Last Class Attended</Label>
                                <Input id="previous_class" v-model="form.previous_class" placeholder="e.g. Primary 6 / JSS 3" />
                            </div>

                            <div class="space-y-2">
                                <Label for="previous_school_address">Previous School Address</Label>
                                <Textarea id="previous_school_address" v-model="form.previous_school_address" placeholder="Street, city, state…" :rows="2" />
                            </div>
                        </div>

                        <!-- Tip card -->
                        <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
                            <Info class="mt-0.5 h-4 w-4 shrink-0" />
                            <p>If you're unsure which session to choose, please contact the school's admissions office for guidance.</p>
                        </div>
                    </div>

                    <!-- Step 3: Guardian & Address -->
                    <div v-show="currentStep === 3" class="space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold tracking-tight">Guardian & Address</h2>
                            <p class="mt-1 text-muted-foreground">Contact details for the applicant's parent or guardian.</p>
                        </div>

                        <div class="rounded-xl border bg-card p-6 shadow-sm space-y-5">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="guardian_name">Guardian / Parent Name <span class="text-destructive">*</span></Label>
                                    <Input id="guardian_name" v-model="form.guardian_name" placeholder="Full name" :class="{ 'border-destructive': form.errors.guardian_name }" />
                                    <p v-if="form.errors.guardian_name" class="text-sm text-destructive">{{ form.errors.guardian_name }}</p>
                                </div>
                                <div class="space-y-2">
                                    <Label for="guardian_relationship">Relationship to Applicant <span class="text-destructive">*</span></Label>
                                    <Select v-model="form.guardian_relationship">
                                        <SelectTrigger id="guardian_relationship" :class="{ 'border-destructive': form.errors.guardian_relationship }"><SelectValue placeholder="Select" /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="r in guardianRelationships" :key="r.value" :value="r.value">{{ r.label }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p v-if="form.errors.guardian_relationship" class="text-sm text-destructive">{{ form.errors.guardian_relationship }}</p>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="guardian_phone">Guardian Phone <span class="text-destructive">*</span></Label>
                                    <Input id="guardian_phone" v-model="form.guardian_phone" type="tel" placeholder="+234 800 000 0000" :class="{ 'border-destructive': form.errors.guardian_phone }" />
                                    <p v-if="form.errors.guardian_phone" class="text-sm text-destructive">{{ form.errors.guardian_phone }}</p>
                                </div>
                                <div class="space-y-2">
                                    <Label for="guardian_email">Guardian Email</Label>
                                    <Input id="guardian_email" v-model="form.guardian_email" type="email" placeholder="parent@email.com" />
                                    <p v-if="form.errors.guardian_email" class="text-sm text-destructive">{{ form.errors.guardian_email }}</p>
                                </div>
                            </div>

                            <Separator />

                            <div class="space-y-2">
                                <Label for="address">Home Address <span class="text-destructive">*</span></Label>
                                <Textarea id="address" v-model="form.address" placeholder="Street address, city, state…" :rows="3" :class="{ 'border-destructive': form.errors.address }" />
                                <p v-if="form.errors.address" class="text-sm text-destructive">{{ form.errors.address }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Documents -->
                    <div v-show="currentStep === 4" class="space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold tracking-tight">Documents</h2>
                            <p class="mt-1 text-muted-foreground">Upload any required supporting documents.</p>
                        </div>

                        <RequiredDocumentInputs
                            :requirements="requirements"
                            :model-value="documentFiles"
                            :errors="form.errors as Record<string, string>"
                            @update:model-value="documentFiles = $event"
                        />

                        <!-- Tip card (only shown when there are requirements) -->
                        <div v-if="requirements.length > 0" class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
                            <Info class="mt-0.5 h-4 w-4 shrink-0" />
                            <p>Accepted file types and size limits are listed for each document. Ensure all required documents are uploaded before submitting.</p>
                        </div>
                    </div>

                    <!-- Step 5: Review & Submit -->
                    <div v-show="currentStep === 5" class="space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold tracking-tight">Review & Submit</h2>
                            <p class="mt-1 text-muted-foreground">Please review your details before submitting.</p>
                        </div>

                        <!-- Review Cards -->
                        <div class="grid gap-4">
                            <!-- Personal -->
                            <div class="rounded-xl border bg-card p-5 shadow-sm">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="font-semibold flex items-center gap-2"><User class="h-4 w-4 text-muted-foreground" /> Personal Information</h3>
                                    <button type="button" class="text-xs text-primary hover:underline" @click="goToStep(1)">Edit</button>
                                </div>
                                <dl class="grid gap-2 sm:grid-cols-2 text-sm">
                                    <div><dt class="text-muted-foreground">Name</dt><dd class="font-medium">{{ form.first_name }} {{ form.last_name }}</dd></div>
                                    <div><dt class="text-muted-foreground">Email</dt><dd>{{ form.email || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Phone</dt><dd>{{ form.phone || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Gender</dt><dd class="capitalize">{{ genderLabel(form.gender) || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Date of Birth</dt><dd>{{ form.date_of_birth ? new Date(form.date_of_birth + 'T00:00:00').toLocaleDateString() : '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Nationality</dt><dd>{{ form.nationality || '—' }}</dd></div>
                                </dl>
                            </div>

                            <!-- Academic -->
                            <div class="rounded-xl border bg-card p-5 shadow-sm">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="font-semibold flex items-center gap-2"><BookOpen class="h-4 w-4 text-muted-foreground" /> Academic Details</h3>
                                    <button type="button" class="text-xs text-primary hover:underline" @click="goToStep(2)">Edit</button>
                                </div>
                                <dl class="grid gap-2 sm:grid-cols-2 text-sm">
                                    <div><dt class="text-muted-foreground">Class</dt><dd class="font-medium">{{ classLabel(form.class_id) || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Session</dt><dd>{{ sessionLabel(form.academic_session_id) || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Previous School</dt><dd>{{ form.previous_school_name || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Last Class</dt><dd>{{ form.previous_class || '—' }}</dd></div>
                                </dl>
                            </div>

                            <!-- Guardian -->
                            <div class="rounded-xl border bg-card p-5 shadow-sm">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="font-semibold flex items-center gap-2"><Users class="h-4 w-4 text-muted-foreground" /> Guardian & Address</h3>
                                    <button type="button" class="text-xs text-primary hover:underline" @click="goToStep(3)">Edit</button>
                                </div>
                                <dl class="grid gap-2 sm:grid-cols-2 text-sm">
                                    <div><dt class="text-muted-foreground">Guardian</dt><dd class="font-medium">{{ form.guardian_name || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Relationship</dt><dd class="capitalize">{{ guardianRelLabel(form.guardian_relationship) || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Guardian Phone</dt><dd>{{ form.guardian_phone || '—' }}</dd></div>
                                    <div><dt class="text-muted-foreground">Guardian Email</dt><dd>{{ form.guardian_email || '—' }}</dd></div>
                                    <div v-if="form.address" class="sm:col-span-2"><dt class="text-muted-foreground">Address</dt><dd>{{ form.address }}</dd></div>
                                </dl>
                            </div>

                            <!-- Documents -->
                            <div v-if="requirements.length > 0" class="rounded-xl border bg-card p-5 shadow-sm">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="font-semibold flex items-center gap-2"><Paperclip class="h-4 w-4 text-muted-foreground" /> Documents</h3>
                                    <button type="button" class="text-xs text-primary hover:underline" @click="goToStep(4)">Edit</button>
                                </div>
                                <ul class="space-y-1 text-sm">
                                    <li v-for="req in requirements" :key="req.uuid" class="flex items-center justify-between gap-2">
                                        <span class="text-muted-foreground">{{ req.name }}</span>
                                        <span v-if="(documentFiles[req.uuid] ?? []).length > 0" class="text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                            {{ (documentFiles[req.uuid] ?? []).length }} file{{ (documentFiles[req.uuid] ?? []).length > 1 ? 's' : '' }}
                                        </span>
                                        <span v-else-if="req.is_required" class="text-xs font-medium text-destructive">Required — missing</span>
                                        <span v-else class="text-xs text-muted-foreground">Not provided</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Declaration -->
                        <div class="rounded-xl border bg-muted/40 p-4 text-sm text-muted-foreground">
                            <p class="font-medium text-foreground mb-1">Declaration</p>
                            <p>By submitting this application, I confirm that all information provided is accurate and complete to the best of my knowledge. I understand that providing false information may result in the application being rejected or admission being revoked.</p>
                        </div>

                        <!-- Server-side errors -->
                        <div v-if="Object.keys(form.errors).length > 0" class="rounded-xl border border-destructive/50 bg-destructive/5 p-4 text-sm text-destructive space-y-1">
                            <p class="font-semibold flex items-center gap-2"><AlertCircle class="h-4 w-4" /> Please fix the following errors:</p>
                            <ul class="ml-6 list-disc space-y-1">
                                <li v-for="(err, field) in form.errors" :key="field">{{ err }}</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="mt-8 flex items-center justify-between">
                        <button
                            v-if="currentStep > 1"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-lg border bg-background px-5 py-2.5 text-sm font-medium shadow-sm hover:bg-muted transition-colors"
                            @click="prevStep"
                        >
                            <ChevronLeft class="h-4 w-4" /> Previous
                        </button>
                        <div v-else />

                        <button
                            v-if="currentStep < totalSteps"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground shadow hover:bg-primary/90 transition-colors"
                            @click="nextStep"
                        >
                            Continue <ChevronRight class="h-4 w-4" />
                        </button>

                        <button
                            v-else
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow hover:bg-primary/90 transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <Send v-else class="h-4 w-4" />
                            {{ form.processing ? 'Submitting…' : 'Submit Application' }}
                        </button>
                    </div>
                </form>
            </main>

            <!-- Footer -->
            <footer class="mt-8 border-t py-6 text-center text-xs text-muted-foreground">
                <p>© {{ new Date().getFullYear() }} {{ school?.name ?? 'TutorsArk' }}. All rights reserved.</p>
                <p class="mt-1">Powered by <span class="font-medium text-foreground">TutorsArk</span></p>
            </footer>
        </template>
    </div>
</template>

<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import RequiredDocumentInputs from '@/components/RequiredDocumentInputs.vue';
import { track } from '@/routes/school/admission-management/applications';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    GraduationCap,
    Info,
    Loader2,
    Paperclip,
    Plus,
    Search,
    Send,
    User,
    Users,
} from 'lucide-vue-next';
import { computed, ref, shallowRef } from 'vue';

interface SelectOption {
    value: string;
    label: string;
}

interface AcademicSessionOption {
    id: number;
    name: string;
    year: number;
}

interface SchoolClassOption {
    id: number;
    name: string;
    code: string;
}

interface DocumentRequirement {
    uuid: string;
    name: string;
    description?: string;
    category: string;
    is_required: boolean;
    allow_multiple: boolean;
    accepted_types?: string[];
    max_size_kb?: number;
}

interface Props {
    submitUrl: string;
    genders: SelectOption[];
    guardianRelationships: SelectOption[];
    academicSessions: AcademicSessionOption[];
    schoolClasses: SchoolClassOption[];
    requirements: DocumentRequirement[];
}

const props = defineProps<Props>();

const page = usePage();
const flash = computed(() => (page.props.flash as Record<string, string>) ?? {});
const school = computed(() => (page.props.school as { name: string } | null) ?? null);

// Steps definition
const steps = [
    { id: 1, title: 'Personal', icon: User },
    { id: 2, title: 'Academic', icon: BookOpen },
    { id: 3, title: 'Guardian', icon: Users },
    { id: 4, title: 'Documents', icon: Paperclip },
    { id: 5, title: 'Review', icon: CheckCircle2 },
];
const totalSteps = steps.length;
const currentStep = ref(1);

const goToStep = (step: number) => {
    currentStep.value = step;
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const nextStep = () => {
    if (currentStep.value === 1 && !validateStep1()) return;
    if (currentStep.value === 2 && !validateStep2()) return;
    if (currentStep.value === 3 && !validateStep3()) return;
    if (currentStep.value === 4 && !validateStep4()) return;
    goToStep(Math.min(currentStep.value + 1, totalSteps));
};
const prevStep = () => goToStep(Math.max(currentStep.value - 1, 1));

// Form
const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    gender: '',
    date_of_birth: '',
    nationality: '',
    class_id: '',
    academic_session_id: '',
    previous_school_name: '',
    previous_class: '',
    previous_school_address: '',
    guardian_name: '',
    guardian_relationship: '',
    guardian_phone: '',
    guardian_email: '',
    address: '',
});

// Document files kept outside useForm to avoid Vue proxy issues with File objects
const documentFiles = shallowRef<Record<string, File[]>>({});

// Client-side per-step validation
const injectErrors = (errors: Record<string, string>) => {
    Object.entries(errors).forEach(([k, v]) => ((form.errors as any)[k] = v));
};
const clearErrors = (...keys: string[]) => {
    keys.forEach((k) => delete (form.errors as any)[k]);
};

const validateStep1 = (): boolean => {
    const e: Record<string, string> = {};
    if (!form.first_name.trim()) e.first_name = 'First name is required.';
    if (!form.last_name.trim())  e.last_name  = 'Last name is required.';
    if (!form.email.trim())      e.email      = 'Email address is required.';
    if (!form.phone.trim())      e.phone      = 'Phone number is required.';
    if (!form.gender)            e.gender     = 'Gender is required.';
    if (!form.date_of_birth)     e.date_of_birth = 'Date of birth is required.';
    if (!form.nationality.trim()) e.nationality = 'Nationality is required.';
    if (Object.keys(e).length > 0) { injectErrors(e); return false; }
    clearErrors('first_name', 'last_name', 'email', 'phone', 'gender', 'date_of_birth', 'nationality');
    return true;
};

const validateStep2 = (): boolean => {
    const e: Record<string, string> = {};
    if (!form.class_id)            e.class_id            = 'Please select a class.';
    if (!form.academic_session_id) e.academic_session_id = 'Please select an academic session.';
    if (Object.keys(e).length > 0) { injectErrors(e); return false; }
    clearErrors('class_id', 'academic_session_id');
    return true;
};

const validateStep3 = (): boolean => {
    const e: Record<string, string> = {};
    if (!form.guardian_name.trim())         e.guardian_name         = 'Guardian name is required.';
    if (!form.guardian_relationship)        e.guardian_relationship = 'Relationship is required.';
    if (!form.guardian_phone.trim())        e.guardian_phone        = 'Guardian phone is required.';
    if (!form.address.trim())               e.address               = 'Home address is required.';
    if (Object.keys(e).length > 0) { injectErrors(e); return false; }
    clearErrors('guardian_name', 'guardian_relationship', 'guardian_phone', 'address');
    return true;
};

const validateStep4 = (): boolean => {
    const e: Record<string, string> = {};
    for (const req of props.requirements) {
        if (req.is_required && (documentFiles.value[req.uuid] ?? []).length === 0) {
            e[`document_files.${req.uuid}`] = `"${req.name}" is required.`;
        }
    }
    if (Object.keys(e).length > 0) { injectErrors(e); return false; }
    return true;
};

const submitForm = () => {
    // Flatten document files into document_files[uuid][] structure
    const files = documentFiles.value;
    form.transform((data) => ({
        ...data,
        ...(Object.keys(files).length > 0 ? { document_files: files } : {}),
    })).post(props.submitUrl, { forceFormData: true });
};

// Display helpers
const genderLabel = (val: string) => props.genders.find((g) => g.value === val)?.label ?? val;
const guardianRelLabel = (val: string) => props.guardianRelationships.find((r) => r.value === val)?.label ?? val;
const classLabel = (val: string) => {
    const c = props.schoolClasses.find((c) => String(c.id) === val);
    return c ? `${c.name} (${c.code})` : val;
};
const sessionLabel = (val: string) => {
    const s = props.academicSessions.find((s) => String(s.id) === val);
    return s ? `${s.name} (${s.year})` : val;
};

// Reset form to start a new application after success
const startNewApplication = () => {
    form.reset();
    documentFiles.value = {};
    currentStep.value = 1;
    // Navigate back to fresh apply form (clears flash)
    window.location.href = window.location.pathname;
};
</script>
