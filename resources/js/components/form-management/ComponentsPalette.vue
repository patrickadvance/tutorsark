<template>
    <div class="space-y-2">
        <h3 class="text-sm font-medium text-muted-foreground">Components</h3>
        <div class="grid grid-cols-2 gap-2">
            <button
                v-for="type in inputTypes"
                :key="type.id"
                type="button"
                class="flex flex-col items-center gap-1.5 rounded-lg border p-3 text-xs transition-colors hover:bg-accent hover:text-accent-foreground"
                @click="$emit('add-component', type)"
            >
                <component :is="getIcon(type.name)" class="h-5 w-5" />
                <span>{{ type.label }}</span>
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import { AlignLeft, Calendar, CheckSquare, Circle, Clock, Hash, HelpCircle, Link2, List, Lock, Mail, Phone, Type, Upload } from 'lucide-vue-next';
import type { Component } from 'vue';

interface InputType {
    id: number;
    name: string;
    label: string;
    has_options: boolean;
}

defineProps<{
    inputTypes: InputType[];
}>();

defineEmits<{
    'add-component': [type: InputType];
}>();

const iconMap: Record<string, Component> = {
    text: Type,
    number: Hash,
    email: Mail,
    date: Calendar,
    textarea: AlignLeft,
    select: List,
    radio: Circle,
    checkbox: CheckSquare,
    file: Upload,
    phone: Phone,
    tel: Phone,
    url: Link2,
    time: Clock,
    password: Lock,
};

const getIcon = (name: string): Component => iconMap[name] || HelpCircle;
</script>
