<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Switch } from '@/components/ui/switch';
import { create, destroy, edit, index } from '@/routes/starships';
import {
    destroy as hideFromPadd,
    update as listOnPadd,
} from '@/routes/starships/visibility';
import type { Starship } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Starships',
                href: index(),
            },
        ],
    },
});

defineProps<{
    starships: (Starship & { is_visible: boolean })[];
}>();

const setVisibility = (starship: Starship, isVisible: boolean) => {
    router.visit(
        isVisible ? listOnPadd(starship.id) : hideFromPadd(starship.id),
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Starships" />

    <div class="px-4 py-6">
        <Heading
            title="Starships"
            description="Manage the stats of your starships"
        />

        <Button as-child>
            <Link :href="create()"><Plus /> New starship</Link>
        </Button>

        <p
            v-if="starships.length === 0"
            class="mt-6 text-sm text-muted-foreground"
        >
            You have no starships yet.
        </p>

        <div v-else class="mt-6 max-w-3xl overflow-x-auto rounded-lg border">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">
                    Your starships
                </caption>
                <thead class="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Name</th>
                        <th scope="col" class="px-4 py-2 font-medium">
                            Space frame
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-2 text-right font-medium"
                        >
                            Scale
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-2 text-right font-medium"
                        >
                            Power
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-2 text-right font-medium"
                        >
                            Shields
                        </th>
                        <th scope="col" class="px-4 py-2 font-medium">
                            On PADD
                        </th>
                        <th scope="col" class="px-4 py-2">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="starship in starships" :key="starship.id">
                        <td class="px-4 py-2 font-medium break-words">
                            <Link
                                :href="edit(starship.id)"
                                class="hover:underline"
                            >
                                {{ starship.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-2 break-words">
                            {{ starship.space_frame }}
                        </td>
                        <td class="px-4 py-2 text-right tabular-nums">
                            {{ starship.scale }}
                        </td>
                        <td class="px-4 py-2 text-right tabular-nums">
                            {{ starship.power }}
                        </td>
                        <td class="px-4 py-2 text-right tabular-nums">
                            {{ starship.shields }}
                        </td>
                        <td class="px-4 py-2">
                            <Switch
                                :model-value="starship.is_visible"
                                :aria-label="`List ${starship.name} on the PADD`"
                                @update:model-value="
                                    (isVisible: boolean) =>
                                        setVisibility(starship, isVisible)
                                "
                            />
                        </td>
                        <td class="px-2 py-1">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="edit(starship.id)"
                                        :aria-label="`Edit ${starship.name}`"
                                    >
                                        <Pencil />
                                    </Link>
                                </Button>

                                <Dialog>
                                    <DialogTrigger as-child>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="`Delete ${starship.name}`"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </DialogTrigger>
                                    <DialogContent>
                                        <Form
                                            v-bind="destroy.form(starship.id)"
                                            :options="{ preserveScroll: true }"
                                            class="min-w-0 space-y-6"
                                            v-slot="{ processing }"
                                        >
                                            <DialogHeader class="space-y-3">
                                                <DialogTitle
                                                    >Delete
                                                    starship?</DialogTitle
                                                >
                                                <DialogDescription
                                                    class="break-words"
                                                >
                                                    "{{ starship.name }}" will
                                                    be permanently deleted.
                                                </DialogDescription>
                                            </DialogHeader>

                                            <DialogFooter class="gap-2">
                                                <DialogClose as-child>
                                                    <Button
                                                        type="button"
                                                        variant="secondary"
                                                    >
                                                        Cancel
                                                    </Button>
                                                </DialogClose>
                                                <Button
                                                    type="submit"
                                                    variant="destructive"
                                                    :disabled="processing"
                                                >
                                                    Delete starship
                                                </Button>
                                            </DialogFooter>
                                        </Form>
                                    </DialogContent>
                                </Dialog>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
