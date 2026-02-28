<template>
    <SchoolLayout container :title="arm.name" class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">{{ arm.name }}</h2>
                <p class="text-muted-foreground">Class arm details</p>
            </div>
            <div class="flex items-center space-x-2">
                <Button variant="outline" @click="openEdit">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
                <Button variant="destructive" @click="deleteArm">
                    <Trash2 class="mr-2 h-4 w-4" />
                    Delete
                </Button>
                <Link :href="showClass.url({ school_class: arm.school_class!.uuid })">
                    <Button variant="ghost">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back to Class
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Stats cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Code</CardDescription>
                </CardHeader>
                <CardContent>
                    <Badge variant="outline" class="text-lg">{{ arm.code }}</Badge>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>School Class</CardDescription>
                </CardHeader>
                <CardContent>
                    <Link
                        :href="showClass.url({ school_class: arm.school_class!.uuid })"
                        class="text-2xl font-semibold hover:underline"
                    >
                        {{ arm.school_class?.name }}
                    </Link>
                    <p v-if="arm.school_class?.division" class="text-sm text-muted-foreground">
                        {{ arm.school_class.division.name }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription>Classroom</CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ arm.class_room?.name || '—' }}
                    </p>
                    <p v-if="arm.class_room" class="text-sm text-muted-foreground">
                        {{ arm.class_room.code }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Description -->
        <Card v-if="arm.description">
            <CardHeader>
                <CardTitle class="text-base">Description</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-muted-foreground">{{ arm.description }}</p>
            </CardContent>
        </Card>

        <!-- Edit Dialog -->
        <ClassArmDialog
            v-model:open="dialogOpen"
            :school-class="arm.school_class!"
            :arm="armForDialog"
            :rooms="rooms"
        />
    </SchoolLayout>
</template>

<script setup lang="ts">
import { show as showClass } from '@/routes/school/class-management/school-classes';
import { destroy as destroyArm } from '@/routes/school/class-management/class-arms';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Edit, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ClassArmDialog from '@/pages/school/modules/class-management/classes/partials/ClassArmDialog.vue';

interface Division {
    id: number;
    name: string;
}

interface SchoolClass {
    id: number;
    uuid: string;
    name: string;
    code: string;
    division?: Division;
}

interface ClassRoom {
    id: number;
    name: string;
    code: string;
}

interface ClassArm {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    class_room_id?: number | null;
    class_room?: ClassRoom | null;
    school_class?: SchoolClass;
}

interface Props {
    arm: ClassArm;
    rooms: { id: number; name: string; code: string }[];
}

const props = defineProps<Props>();

const dialogOpen = ref(false);

const armForDialog = computed(() => ({
    uuid:          props.arm.uuid,
    name:          props.arm.name,
    code:          props.arm.code,
    description:   props.arm.description,
    class_room_id: props.arm.class_room_id,
}));

const openEdit = () => {
    dialogOpen.value = true;
};

const deleteArm = () => {
    if (!confirm(`Delete arm "${props.arm.name}"? This cannot be undone.`)) return;
        router.delete(destroyArm.url({ class_arm: props.arm.uuid }), {
            onSuccess: () => router.visit(showClass.url({ school_class: props.arm.school_class!.uuid })),
    });
};
</script>
