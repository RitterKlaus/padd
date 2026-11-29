<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import StarshipFields from '@/components/StarshipFields.vue';
import { Button } from '@/components/ui/button';
import { edit, index, update } from '@/routes/starships';
import type { Starship } from '@/types';

defineOptions({
    layout: (props: { starship: Starship }) => ({
        breadcrumbs: [
            { title: 'Starships', href: index() },
            { title: 'Edit starship', href: edit(props.starship.id) },
        ],
    }),
});

defineProps<{
    starship: Starship;
}>();
</script>

<template>
    <Head title="Edit starship" />

    <div class="px-4 py-6">
        <Heading
            title="Edit starship"
            description="Change the stats of this starship"
        />

        <Form
            v-bind="update.form(starship.id)"
            class="max-w-2xl space-y-6"
            v-slot="{ errors, processing }"
        >
            <StarshipFields :starship="starship" :errors="errors" />

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing">Save</Button>
                <Button variant="secondary" as-child>
                    <Link :href="index()">Cancel</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
