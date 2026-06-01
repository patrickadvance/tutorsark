<script setup lang="ts">
import { usePortalContext } from '@/composables/usePortalContext';
import {
    Banknote,
    BookCopy,
    BookOpen,
    Briefcase,
    Bus,
    GraduationCap,
    LayoutDashboard,
    UserX,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

const { portal, user, school } = usePortalContext();

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'Good morning';
    if (h < 17) return 'Good afternoon';
    return 'Good evening';
});

const today = computed(() =>
    new Date().toLocaleDateString('en-GB', {
        weekday: 'long',
        day:     'numeric',
        month:   'long',
        year:    'numeric',
    }),
);

const portalMeta = computed(() => {
    switch (portal.value) {
        case 'teacher':   return { label: 'Teacher Portal',   icon: GraduationCap  };
        case 'student':   return { label: 'Student Portal',   icon: BookOpen       };
        case 'guardian':  return { label: 'Guardian Portal',  icon: Users          };
        case 'staff':     return { label: 'Staff Portal',     icon: Briefcase      };
        case 'finance':   return { label: 'Finance Portal',   icon: Banknote       };
        case 'transport': return { label: 'Transport Portal', icon: Bus            };
        case 'library':   return { label: 'Library Portal', icon: BookCopy       };
        case 'general':   return { label: 'General',       icon: UserX          };
        default:          return { label: 'Admin Portal',   icon: LayoutDashboard };
    }
});
</script>

<template>
    <div class="relative overflow-hidden rounded-xl border bg-linear-to-br from-primary/20 via-primary/8 to-transparent">
        <!-- Decorative rings -->
        <div class="pointer-events-none absolute -right-12 -top-12 h-52 w-52 rounded-full border-24 border-primary/8 opacity-60" />
        <div class="pointer-events-none absolute -bottom-8 -right-4 h-28 w-28 rounded-full border-12 border-primary/5" />

        <div class="relative flex flex-col gap-6 px-6 py-6 sm:flex-row sm:items-center sm:justify-between">
            <!-- Left: school identity + greeting -->
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-primary/15 ring-1 ring-primary/20">
                    <img
                        v-if="school?.logo"
                        :src="school.logo"
                        :alt="school?.name"
                        class="h-full w-full object-cover"
                    />
                    <component v-else :is="portalMeta.icon" class="h-7 w-7 text-primary" />
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-widest text-primary/80">
                        {{ portalMeta.label }}
                    </p>
                    <h2 class="text-xl font-bold leading-tight tracking-tight">
                        {{ school?.name ?? 'School Dashboard' }}
                    </h2>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        {{ greeting }}, <span class="font-semibold text-foreground">{{ user?.name }}</span> 👋
                    </p>
                </div>
            </div>

            <!-- Right: date + meta -->
            <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                <span class="text-sm font-medium text-foreground">{{ today }}</span>
                <span v-if="school?.address" class="text-xs text-muted-foreground">{{ school.address }}</span>
                <span v-if="school?.email" class="text-xs text-muted-foreground">{{ school.email }}</span>
            </div>
        </div>
    </div>
</template>
