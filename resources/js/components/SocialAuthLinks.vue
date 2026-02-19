<script setup lang="ts">
import { Chrome, Facebook, Github, Linkedin, Loader2, Twitter } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

interface Props {
    /** Base tabindex for accessibility */
    baseTabIndex?: number;
    /** Whether the social links are disabled */
    disabled?: boolean;
    /** Text variant: 'login' or 'register' */
    variant?: 'login' | 'register';
    /** Providers to show - if not specified, shows all configured providers */
    providers?: Array<'google' | 'github' | 'facebook' | 'x' | 'linkedin-openid'>;
    /** Callback URL to return to after authentication */
    callbackUrl?: string;
    /** Show provider names alongside icons */
    showNames?: boolean;
    /** Layout: 'horizontal' or 'grid' */
    layout?: 'horizontal' | 'grid';
    /** School ID for SSO authentication */
    schoolId?: number; 
}

const props = withDefaults(defineProps<Props>(), {
    baseTabIndex: 6,
    disabled: false,
    variant: 'login',
    providers: () => ['google', 'github', 'facebook', 'x', 'linkedin-openid'],
    showNames: false,
    layout: 'horizontal',
    schoolId: 0
});

const page = usePage();
const loadingProvider = ref<string | null>(null);

const providerConfig = {
    google: {
        name: 'Google',
        icon: Chrome,
        color: 'hover:text-red-600 hover:border-red-200',
        title: props.variant === 'login' ? 'Sign in with Google' : 'Sign up with Google'
    },
    github: {
        name: 'GitHub',
        icon: Github,
        color: 'hover:text-gray-900 hover:border-gray-300',
        title: props.variant === 'login' ? 'Sign in with GitHub' : 'Sign up with GitHub'
    },
    facebook: {
        name: 'Facebook',
        icon: Facebook,
        color: 'hover:text-blue-600 hover:border-blue-200',
        title: props.variant === 'login' ? 'Sign in with Facebook' : 'Sign up with Facebook'
    },
    x: {
        name: 'X',
        icon: Twitter,
        color: 'hover:text-black hover:border-gray-300',
        title: props.variant === 'login' ? 'Sign in with X' : 'Sign up with X'
    },
    'linkedin-openid': {
        name: 'LinkedIn',
        icon: Linkedin,
        color: 'hover:text-blue-700 hover:border-blue-200',
        title: props.variant === 'login' ? 'Sign in with LinkedIn' : 'Sign up with LinkedIn'
    }
};

const visibleProviders = computed(() => {
    return props.providers.filter(provider => provider in providerConfig);
});

const containerClasses = computed(() => {
    const base = 'flex gap-3';
    if (props.layout === 'grid') {
        return `${base} flex-wrap justify-center`;
    }
    return `${base} justify-center`;
});

const handleSocialAuth = (provider: string) => {
    if (props.disabled || loadingProvider.value) return;
    
    loadingProvider.value = provider;
    
    // Build the URL with optional callback parameter
    const appDomain = (page.props.app as any)?.domain || window.location.hostname;
    let url = `https://${appDomain}/login/${provider}`;

    // Include callback URL and school ID as query parameters if provided
    const queryParams: Record<string, string> = {};

    if (props.callbackUrl) {
        queryParams.callback_url = props.callbackUrl;
    }

    if (props.schoolId) {
        queryParams.school = props.schoolId.toString();
    }

    if (Object.keys(queryParams).length > 0) {
        url += `?${new URLSearchParams(queryParams).toString()}`;
    }
    
    // Navigate to the social auth URL
    window.location.href = url;
};

const getButtonClass = (provider: string) => {
    const config = providerConfig[provider as keyof typeof providerConfig];
    const baseClass = 'inline-flex items-center justify-center rounded-md border border-input bg-background text-sm font-medium whitespace-nowrap ring-offset-background transition-all duration-200 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50';
    
    const sizeClass = props.showNames ? 'h-10 px-4 py-2 gap-2' : 'h-10 w-10';
    const colorClass = loadingProvider.value === provider ? 'opacity-70' : config.color;
    
    return `${baseClass} ${sizeClass} ${colorClass}`;
};
</script>

<template>
    <div :class="containerClasses">
        <button
            v-for="(provider, index) in visibleProviders"
            :key="provider"
            :title="providerConfig[provider].title"
            :tabindex="baseTabIndex + index"
            :disabled="disabled || loadingProvider !== null"
            :class="getButtonClass(provider)"
            @click="handleSocialAuth(provider)"
        >
            <Loader2 
                v-if="loadingProvider === provider" 
                class="h-4 w-4 animate-spin" 
            />
            <component 
                v-else
                :is="providerConfig[provider].icon" 
                class="h-4 w-4" 
            />
            <span v-if="showNames && loadingProvider !== provider">
                {{ providerConfig[provider].name }}
            </span>
            <span v-else-if="showNames && loadingProvider === provider">
                Connecting...
            </span>
        </button>
    </div>
</template>