<template>
    <PublicLayout title="Apply for Admission" max-width="max-w-5xl" :no-padding="true">
        <template #header-extra>
            <!-- Step indicator — hidden on success screen -->
            <div v-if="!flash.success" class="border-b bg-background">
                <!-- Animated progress fill -->
                <div class="h-0.5 overflow-hidden bg-muted">
                    <div
                        class="h-full bg-primary transition-[width] duration-500 ease-out"
                        :style="{ width: `${((currentStep - 1) / (totalSteps - 1)) * 100}%` }"
                    />
                </div>
                <!-- Numbered step circles -->
                <div class="mx-auto max-w-3xl px-4 py-3 sm:px-6">
                    <div class="flex items-center">
                        <template v-for="(step, idx) in steps" :key="step.id">
                            <button
                                type="button"
                                class="flex shrink-0 flex-col items-center gap-1.5 disabled:cursor-default"
                                :disabled="idx + 1 > currentStep"
                                @click="idx + 1 < currentStep ? goToStep(idx + 1) : null"
                            >
                                <div
                                    class="flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition-all duration-300"
                                    :class="[
                                        currentStep > idx + 1
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : currentStep === idx + 1
                                                ? 'border-primary bg-primary text-primary-foreground ring-4 ring-primary/20'
                                                : 'border-border bg-background text-muted-foreground',
                                    ]"
                                >
                                    <Check v-if="currentStep > idx + 1" class="h-3 w-3" style="stroke-width:3" />
                                    <span v-else>{{ idx + 1 }}</span>
                                </div>
                                <span
                                    class="hidden text-[10px] font-medium leading-none transition-colors duration-200 sm:block"
                                    :class="currentStep >= idx + 1 ? 'text-primary' : 'text-muted-foreground'"
                                >{{ step.title }}</span>
                            </button>
                            <div
                                v-if="idx < steps.length - 1"
                                class="mx-2 h-px flex-1 transition-all duration-500"
                                :class="currentStep > idx + 1 ? 'bg-primary' : 'bg-border'"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- ── Success Screen ─────────────────────────────────────────────── -->
        <div v-if="flash.success" class="flex min-h-[70vh] items-center justify-center px-4 py-16">
            <div class="w-full max-w-lg">
                <!-- Animated icon -->
                <div class="mb-6 flex justify-center">
                    <div class="relative flex h-24 w-24 items-center justify-center">
                        <div class="absolute inset-0 animate-ping rounded-full bg-green-500/10" />
                        <div class="relative flex h-24 w-24 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                            <CheckCircle2 class="h-12 w-12 text-green-600 dark:text-green-400" />
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <h1 class="text-3xl font-bold tracking-tight">Application Submitted!</h1>
                    <p class="mt-3 text-muted-foreground">{{ flash.success }}</p>
                </div>

                <!-- Reference code with copy button -->
                <div v-if="flash.reference_code" class="mt-6 rounded-2xl border-2 border-dashed border-primary/30 bg-primary/5 p-6 text-center">
                    <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Your Reference Code</p>
                    <p class="mt-2 font-mono text-3xl font-bold tracking-wider text-primary">{{ flash.reference_code }}</p>
                    <p class="mt-2 text-xs text-muted-foreground">Keep this safe — you'll need it to track your application.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex items-center gap-2 rounded-lg border bg-background px-4 py-2 text-xs font-medium shadow-sm transition-colors hover:bg-muted"
                        @click="copyCode(flash.reference_code)"
                    >
                        <Check v-if="copied" class="h-3.5 w-3.5 text-green-600" />
                        <Copy v-else class="h-3.5 w-3.5" />
                        {{ copied ? 'Copied!' : 'Copy Code' }}
                    </button>
                </div>

                <!-- What happens next -->
                <div class="mt-6 rounded-2xl border bg-card p-5 shadow-sm">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-widest text-muted-foreground">What Happens Next</p>
                    <ol class="space-y-3">
                        <li v-for="(item, i) in nextSteps" :key="i" class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">{{ i + 1 }}</span>
                            <p class="text-sm text-muted-foreground">{{ item }}</p>
                        </li>
                    </ol>
                </div>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-between">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground shadow transition-colors hover:bg-primary/90"
                        @click="startNewApplication"
                    >
                        <Plus class="h-4 w-4" /> Submit Another Application
                    </button>
                    <a
                        :href="track.url()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border px-6 py-2.5 text-sm font-medium transition-colors hover:bg-muted/70"
                    >
                        <Search class="h-4 w-4" /> Track Application
                    </a>
                </div>
            </div>
        </div>

        <!-- ── Application Form ───────────────────────────────────────────────── -->
        <template v-else>
            <div class="mx-auto max-w-5xl px-4 pb-6 pt-6 sm:px-6">

                <!-- Schedule banner (top, no bank account strip) -->
                <div v-if="props.schedule" class="mb-5 overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="flex items-start gap-3 p-4 sm:p-5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <CalendarDays class="h-5 w-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Admission Schedule</p>
                            <p class="mt-0.5 font-bold">{{ props.schedule.name }}</p>
                            <p v-if="props.schedule.session" class="text-xs text-muted-foreground">{{ props.schedule.session }}</p>
                        </div>
                        <div v-if="props.schedule.application_fee" class="shrink-0 text-right">
                            <p class="text-xs text-muted-foreground">Application Fee</p>
                            <p class="font-bold text-primary">{{ formatFee(props.schedule.application_fee) }}</p>
                        </div>
                    </div>
                    <div v-if="props.schedule.application_fee" class="flex items-start gap-2 border-t bg-amber-50/60 px-4 py-2.5 dark:bg-amber-950/20">
                        <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-600 dark:text-amber-400" />
                        <p class="text-xs text-amber-700 dark:text-amber-300">
                            A non-refundable application fee of <strong>{{ formatFee(props.schedule.application_fee) }}</strong> is required.
                            After submitting this form, you will be asked to provide your payment reference.
                        </p>
                    </div>
                </div>

                <!-- Two-column layout: form + bank account sidebar -->
                <div class="flex flex-col gap-6 lg:flex-row lg:items-start">

                    <!-- Main form -->
                    <div class="min-w-0 flex-1">

                        <form @submit.prevent="submitForm" class="space-y-5">

                    <!-- ── Step 1: Personal Information ── -->
                    <div v-show="currentStep === 1" class="space-y-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <User class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold tracking-tight">Personal Information</h2>
                                <p class="text-sm text-muted-foreground">Tell us about the applicant.</p>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div class="space-y-5 p-5 sm:p-6">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="first_name">First Name <span class="text-destructive">*</span></Label>
                                        <Input id="first_name" v-model="form.first_name" placeholder="e.g. John" :class="{ 'border-destructive': form.errors.first_name }" />
                                        <p v-if="form.errors.first_name" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.first_name }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="last_name">Last Name <span class="text-destructive">*</span></Label>
                                        <Input id="last_name" v-model="form.last_name" placeholder="e.g. Doe" :class="{ 'border-destructive': form.errors.last_name }" />
                                        <p v-if="form.errors.last_name" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.last_name }}</p>
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="email">Email Address <span class="text-destructive">*</span></Label>
                                        <Input id="email" v-model="form.email" type="email" placeholder="john.doe@email.com" :class="{ 'border-destructive': form.errors.email }" />
                                        <p v-if="form.errors.email" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.email }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="phone">Phone Number <span class="text-destructive">*</span></Label>
                                        <Input id="phone" v-model="form.phone" type="tel" placeholder="+234 800 000 0000" :class="{ 'border-destructive': form.errors.phone }" />
                                        <p v-if="form.errors.phone" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.phone }}</p>
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="gender">Gender <span class="text-destructive">*</span></Label>
                                        <Select v-model="form.gender">
                                            <SelectTrigger id="gender" :class="{ 'border-destructive': form.errors.gender }"><SelectValue placeholder="Select gender" /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="form.errors.gender" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.gender }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="date_of_birth">Date of Birth <span class="text-destructive">*</span></Label>
                                        <Input id="date_of_birth" v-model="form.date_of_birth" type="date" :class="{ 'border-destructive': form.errors.date_of_birth }" />
                                        <p v-if="form.errors.date_of_birth" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.date_of_birth }}</p>
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="nationality">Nationality <span class="text-destructive">*</span></Label>
                                    <Input id="nationality" v-model="form.nationality" placeholder="e.g. Nigerian" :class="{ 'border-destructive': form.errors.nationality }" />
                                    <p v-if="form.errors.nationality" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.nationality }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2 rounded-b-2xl border-t bg-blue-50/60 px-5 py-3 dark:bg-blue-950/20">
                                <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-blue-600 dark:text-blue-400" />
                                <p class="text-xs text-blue-700 dark:text-blue-300">Use a unique email address for each student — it will be used to create their student account.</p>
                            </div>
                        </div>
                    </div>

                    <!-- ── Step 2: Academic Details ── -->
                    <div v-show="currentStep === 2" class="space-y-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <BookOpen class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold tracking-tight">Academic Details</h2>
                                <p class="text-sm text-muted-foreground">Which class and session is the applicant applying for?</p>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div class="space-y-5 p-5 sm:p-6">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="class_id">Applying For Class <span class="text-destructive">*</span></Label>
                                        <Select v-model="form.class_id">
                                            <SelectTrigger id="class_id" :class="{ 'border-destructive': form.errors.class_id }"><SelectValue placeholder="Select a class" /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="c in schoolClasses" :key="c.id" :value="String(c.id)">{{ c.name }} ({{ c.code }})</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="form.errors.class_id" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.class_id }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="academic_session_id">Academic Session <span class="text-destructive">*</span></Label>
                                        <Select v-model="form.academic_session_id">
                                            <SelectTrigger id="academic_session_id" :class="{ 'border-destructive': form.errors.academic_session_id }"><SelectValue placeholder="Select session" /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="s in academicSessions" :key="s.id" :value="String(s.id)">{{ s.name }} ({{ s.year }})</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="form.errors.academic_session_id" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.academic_session_id }}</p>
                                    </div>
                                </div>

                                <Separator />

                                <div>
                                    <h3 class="text-sm font-semibold">Previous School <span class="ml-1 text-xs font-normal text-muted-foreground">(optional)</span></h3>
                                    <p class="mt-0.5 text-xs text-muted-foreground">Information about the school the applicant last attended.</p>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="previous_school_name">Previous School Name</Label>
                                        <Input id="previous_school_name" v-model="form.previous_school_name" placeholder="e.g. Sunshine Primary School" />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="previous_class">Last Class Attended</Label>
                                        <Input id="previous_class" v-model="form.previous_class" placeholder="e.g. Primary 6 / JSS 3" />
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="previous_school_address">Previous School Address</Label>
                                    <Textarea id="previous_school_address" v-model="form.previous_school_address" placeholder="Street, city, state…" :rows="2" />
                                </div>
                            </div>
                            <div class="flex items-start gap-2 rounded-b-2xl border-t bg-blue-50/60 px-5 py-3 dark:bg-blue-950/20">
                                <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-blue-600 dark:text-blue-400" />
                                <p class="text-xs text-blue-700 dark:text-blue-300">If you're unsure which session to choose, please contact the school's admissions office for guidance.</p>
                            </div>
                        </div>
                    </div>

                    <!-- ── Step 3: Guardian & Address ── -->
                    <div v-show="currentStep === 3" class="space-y-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <Users class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold tracking-tight">Guardian & Address</h2>
                                <p class="text-sm text-muted-foreground">Contact details for the applicant's parent or guardian.</p>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                            <div class="space-y-5 p-5 sm:p-6">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="guardian_name">Guardian / Parent Name <span class="text-destructive">*</span></Label>
                                        <Input id="guardian_name" v-model="form.guardian_name" placeholder="Full name" :class="{ 'border-destructive': form.errors.guardian_name }" />
                                        <p v-if="form.errors.guardian_name" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.guardian_name }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="guardian_relationship">Relationship to Applicant <span class="text-destructive">*</span></Label>
                                        <Select v-model="form.guardian_relationship">
                                            <SelectTrigger id="guardian_relationship" :class="{ 'border-destructive': form.errors.guardian_relationship }"><SelectValue placeholder="Select" /></SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="r in guardianRelationships" :key="r.value" :value="r.value">{{ r.label }}</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="form.errors.guardian_relationship" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.guardian_relationship }}</p>
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="guardian_phone">Guardian Phone <span class="text-destructive">*</span></Label>
                                        <Input id="guardian_phone" v-model="form.guardian_phone" type="tel" placeholder="+234 800 000 0000" :class="{ 'border-destructive': form.errors.guardian_phone }" />
                                        <p v-if="form.errors.guardian_phone" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.guardian_phone }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="guardian_email">Guardian Email</Label>
                                        <Input id="guardian_email" v-model="form.guardian_email" type="email" placeholder="parent@email.com" />
                                        <p v-if="form.errors.guardian_email" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.guardian_email }}</p>
                                    </div>
                                </div>
                                <Separator />
                                <div class="space-y-1.5">
                                    <Label for="address">Home Address <span class="text-destructive">*</span></Label>
                                    <Textarea id="address" v-model="form.address" placeholder="Street address, city, state…" :rows="3" :class="{ 'border-destructive': form.errors.address }" />
                                    <p v-if="form.errors.address" class="flex items-center gap-1 text-xs text-destructive"><AlertCircle class="h-3 w-3" />{{ form.errors.address }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Step 4: Documents ── -->
                    <div v-show="currentStep === 4" class="space-y-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <Paperclip class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold tracking-tight">Documents</h2>
                                <p class="text-sm text-muted-foreground">Upload any required supporting documents.</p>
                            </div>
                        </div>

                        <RequiredDocumentInputs
                            :requirements="requirements"
                            :model-value="documentFiles"
                            :errors="form.errors as Record<string, string>"
                            @update:model-value="documentFiles = $event"
                        />

                        <div v-if="requirements.length > 0" class="flex items-start gap-2 rounded-2xl border border-blue-200 bg-blue-50/60 px-5 py-3 dark:border-blue-800 dark:bg-blue-950/20">
                            <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-blue-600 dark:text-blue-400" />
                            <p class="text-xs text-blue-700 dark:text-blue-300">Accepted file types and size limits are listed for each document. Ensure all required documents are uploaded before submitting.</p>
                        </div>
                    </div>

                    <!-- ── Step 5: Review & Submit ── -->
                    <div v-show="currentStep === 5" class="space-y-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <CheckCircle2 class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-xl font-bold tracking-tight">Review & Submit</h2>
                                <p class="text-sm text-muted-foreground">Confirm your details before submitting.</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <!-- Personal -->
                            <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div class="flex items-center justify-between border-b bg-muted/30 px-5 py-3">
                                    <div class="flex items-center gap-2 text-sm font-semibold"><User class="h-4 w-4 text-primary" /> Personal Information</div>
                                    <button type="button" class="text-xs font-medium text-primary hover:underline" @click="goToStep(1)">Edit</button>
                                </div>
                                <dl class="grid gap-x-6 gap-y-3 p-5 text-sm sm:grid-cols-2">
                                    <div><dt class="text-xs text-muted-foreground">Full Name</dt><dd class="mt-0.5 font-medium">{{ form.first_name }} {{ form.last_name }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Email</dt><dd class="mt-0.5 truncate">{{ form.email || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Phone</dt><dd class="mt-0.5">{{ form.phone || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Gender</dt><dd class="mt-0.5 capitalize">{{ genderLabel(form.gender) || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Date of Birth</dt><dd class="mt-0.5">{{ form.date_of_birth ? new Date(form.date_of_birth + 'T00:00:00').toLocaleDateString() : '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Nationality</dt><dd class="mt-0.5">{{ form.nationality || '—' }}</dd></div>
                                </dl>
                            </div>

                            <!-- Academic -->
                            <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div class="flex items-center justify-between border-b bg-muted/30 px-5 py-3">
                                    <div class="flex items-center gap-2 text-sm font-semibold"><BookOpen class="h-4 w-4 text-primary" /> Academic Details</div>
                                    <button type="button" class="text-xs font-medium text-primary hover:underline" @click="goToStep(2)">Edit</button>
                                </div>
                                <dl class="grid gap-x-6 gap-y-3 p-5 text-sm sm:grid-cols-2">
                                    <div><dt class="text-xs text-muted-foreground">Class</dt><dd class="mt-0.5 font-medium">{{ classLabel(form.class_id) || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Session</dt><dd class="mt-0.5">{{ sessionLabel(form.academic_session_id) || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Previous School</dt><dd class="mt-0.5">{{ form.previous_school_name || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Last Class</dt><dd class="mt-0.5">{{ form.previous_class || '—' }}</dd></div>
                                </dl>
                            </div>

                            <!-- Guardian -->
                            <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div class="flex items-center justify-between border-b bg-muted/30 px-5 py-3">
                                    <div class="flex items-center gap-2 text-sm font-semibold"><Users class="h-4 w-4 text-primary" /> Guardian & Address</div>
                                    <button type="button" class="text-xs font-medium text-primary hover:underline" @click="goToStep(3)">Edit</button>
                                </div>
                                <dl class="grid gap-x-6 gap-y-3 p-5 text-sm sm:grid-cols-2">
                                    <div><dt class="text-xs text-muted-foreground">Guardian</dt><dd class="mt-0.5 font-medium">{{ form.guardian_name || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Relationship</dt><dd class="mt-0.5 capitalize">{{ guardianRelLabel(form.guardian_relationship) || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Guardian Phone</dt><dd class="mt-0.5">{{ form.guardian_phone || '—' }}</dd></div>
                                    <div><dt class="text-xs text-muted-foreground">Guardian Email</dt><dd class="mt-0.5">{{ form.guardian_email || '—' }}</dd></div>
                                    <div v-if="form.address" class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Address</dt><dd class="mt-0.5">{{ form.address }}</dd></div>
                                </dl>
                            </div>

                            <!-- Documents -->
                            <div v-if="requirements.length > 0" class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div class="flex items-center justify-between border-b bg-muted/30 px-5 py-3">
                                    <div class="flex items-center gap-2 text-sm font-semibold"><Paperclip class="h-4 w-4 text-primary" /> Documents</div>
                                    <button type="button" class="text-xs font-medium text-primary hover:underline" @click="goToStep(4)">Edit</button>
                                </div>
                                <ul class="divide-y px-5 py-2">
                                    <li v-for="req in requirements" :key="req.uuid" class="flex items-center justify-between gap-2 py-2.5 text-sm">
                                        <span class="text-muted-foreground">{{ req.name }}</span>
                                        <span v-if="(documentFiles[req.uuid] ?? []).length > 0" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400">
                                            <Check class="h-3 w-3" /> {{ (documentFiles[req.uuid] ?? []).length }} file{{ (documentFiles[req.uuid] ?? []).length > 1 ? 's' : '' }}
                                        </span>
                                        <span v-else-if="req.is_required" class="inline-flex items-center gap-1 rounded-full bg-destructive/10 px-2.5 py-0.5 text-xs font-medium text-destructive">
                                            <AlertCircle class="h-3 w-3" /> Missing
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">Not provided</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Declaration -->
                        <div class="rounded-2xl border bg-muted/30 p-5 text-sm">
                            <p class="mb-1 font-semibold">Declaration</p>
                            <p class="text-xs leading-relaxed text-muted-foreground">By submitting this application, I confirm that all information provided is accurate and complete to the best of my knowledge. I understand that providing false information may result in the application being rejected or admission being revoked.</p>
                        </div>

                        <!-- Server-side errors -->
                        <div v-if="Object.keys(form.errors).length > 0" class="rounded-2xl border border-destructive/50 bg-destructive/5 p-5 text-sm text-destructive">
                            <p class="mb-2 flex items-center gap-2 font-semibold"><AlertCircle class="h-4 w-4" /> Please fix the following errors:</p>
                            <ul class="ml-6 list-disc space-y-1 text-xs">
                                <li v-for="(err, field) in form.errors" :key="field">{{ err }}</li>
                            </ul>
                        </div>
                    </div>

                </form>

                <!-- Navigation Buttons -->
                <div class="mt-8 flex items-center justify-between">
                    <button
                        v-if="currentStep > 1"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border bg-background px-5 py-2.5 text-sm font-medium shadow-sm transition-colors hover:bg-muted"
                        @click="prevStep"
                    >
                        <ChevronLeft class="h-4 w-4" /> Previous
                    </button>
                    <div v-else />

                    <div class="flex items-center gap-3">
                        <span class="hidden text-xs text-muted-foreground sm:block">Step {{ currentStep }} of {{ totalSteps }}</span>
                        <button
                            v-if="currentStep < totalSteps"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground shadow transition-colors hover:bg-primary/90"
                            @click="nextStep"
                        >
                            Continue <ChevronRight class="h-4 w-4" />
                        </button>
                        <button
                            v-else
                            type="button"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground shadow transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                            @click="submitForm"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <Send v-else class="h-4 w-4" />
                            {{ form.processing ? 'Submitting…' : 'Submit Application' }}
                        </button>
                    </div>
                </div>
                    </div><!-- end main form col -->

                    <!-- Bank account sidebar -->
                    <div v-if="props.schedule?.bank_account" class="shrink-0 lg:sticky lg:top-6 lg:w-64">
                        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                            <div class="border-b bg-blue-50/60 px-4 py-3 dark:bg-blue-950/20">
                                <p class="text-xs font-semibold uppercase tracking-widest text-blue-700 dark:text-blue-300">Pay Application Fee Into</p>
                            </div>
                            <div class="space-y-3 p-4">
                                <div>
                                    <p class="text-xs text-muted-foreground">Bank</p>
                                    <p class="text-sm font-semibold">{{ props.schedule.bank_account.bank_name }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-muted-foreground">Account Name</p>
                                    <p class="text-sm font-semibold">{{ props.schedule.bank_account.account_name }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-muted-foreground">Account Number</p>
                                    <p class="font-mono text-lg font-bold tracking-wider">{{ props.schedule.bank_account.account_number }}</p>
                                </div>
                                <div v-if="props.schedule.application_fee" class="rounded-lg bg-primary/5 px-3 py-2 text-center">
                                    <p class="text-xs text-muted-foreground">Amount</p>
                                    <p class="text-base font-bold text-primary">{{ formatFee(props.schedule.application_fee) }}</p>
                                </div>
                            </div>
                        </div>
                    </div><!-- end sidebar -->

                </div><!-- end flex row -->
            </div>
        </template>
    </PublicLayout>
</template>

<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import RequiredDocumentInputs from '@/components/RequiredDocumentInputs.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { track } from '@/routes/school/admission-management/applications';
import { useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    CalendarDays,
    Check,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Copy,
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
    schedule?: {
        uuid: string;
        name: string;
        slug: string;
        description: string | null;
        session: string | null;
        academic_session_id: number | null;
        opens_at: string;
        closes_at: string | null;
        application_fee: number | null;
        fee_payment_instructions: string | null;
        bank_account: {
            bank_name: string;
            account_name: string;
            account_number: string;
        } | null;
    };
}

const props = defineProps<Props>();

const page = usePage();
const flash = computed(() => (page.props.flash as Record<string, string>) ?? {});

function formatFee(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);
}

const copied = ref(false);
const copyCode = (code: string) => {
    navigator.clipboard.writeText(code);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const nextSteps = [
    'Our admissions team will review your application within 3–5 working days.',
    "You'll receive a notification via email or phone once a decision has been made.",
    'Keep your reference code safe — you may need it for further correspondence.',
];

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
