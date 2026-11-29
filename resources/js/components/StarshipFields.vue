<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Starship } from '@/types';

defineProps<{
    starship?: Starship;
    errors: Partial<Record<string, string>>;
}>();

type StatField = {
    name: keyof Starship & string;
    label: string;
    min: number;
    max: number;
    startsRow?: boolean;
};

const blocks: { title: string; fields: StatField[] }[] = [
    {
        title: 'Systems',
        fields: [
            { name: 'engines', label: 'Engines', min: 0, max: 20 },
            { name: 'computers', label: 'Computers', min: 0, max: 20 },
            { name: 'weapons', label: 'Weapons', min: 0, max: 20 },
            { name: 'structure', label: 'Structure', min: 0, max: 20 },
            { name: 'sensors', label: 'Sensors', min: 0, max: 20 },
            {
                name: 'communications',
                label: 'Communications',
                min: 0,
                max: 20,
            },
        ],
    },
    {
        title: 'Departments',
        fields: [
            { name: 'command', label: 'Command', min: 0, max: 10 },
            { name: 'security', label: 'Security', min: 0, max: 10 },
            { name: 'science', label: 'Science', min: 0, max: 10 },
            { name: 'conn', label: 'Conn', min: 0, max: 10 },
            { name: 'engineering', label: 'Engineering', min: 0, max: 10 },
            { name: 'medicine', label: 'Medicine', min: 0, max: 10 },
        ],
    },
    {
        title: 'Structure',
        fields: [
            { name: 'power', label: 'Power', min: 0, max: 50 },
            { name: 'scale', label: 'Scale', min: 1, max: 20 },
            {
                name: 'shields',
                label: 'Shields',
                min: 0,
                max: 30,
                startsRow: true,
            },
            { name: 'resistance', label: 'Resistance', min: 0, max: 20 },
        ],
    },
];
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input
                id="name"
                name="name"
                :default-value="starship?.name"
                required
                maxlength="255"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="space_frame">Space frame</Label>
            <Input
                id="space_frame"
                name="space_frame"
                :default-value="starship?.space_frame"
                required
                maxlength="255"
            />
            <InputError :message="errors.space_frame" />
        </div>

        <fieldset
            v-for="block in blocks"
            :key="block.title"
            class="grid gap-6 sm:grid-cols-3"
        >
            <legend class="mb-4 text-base font-medium">
                {{ block.title }}
            </legend>
            <div
                v-for="stat in block.fields"
                :key="stat.name"
                class="grid gap-2"
                :class="{ 'sm:col-start-1': stat.startsRow }"
            >
                <Label :for="stat.name">{{ stat.label }}</Label>
                <Input
                    :id="stat.name"
                    :name="stat.name"
                    type="number"
                    inputmode="numeric"
                    :default-value="starship?.[stat.name]"
                    required
                    :min="stat.min"
                    :max="stat.max"
                    step="1"
                />
                <InputError :message="errors[stat.name]" />
            </div>
        </fieldset>
    </div>
</template>
