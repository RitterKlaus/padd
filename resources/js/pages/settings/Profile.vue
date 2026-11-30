<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AiSettingsController from '@/actions/App/Http/Controllers/Settings/AiSettingsController';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    aiSettings: {
        url: string | null;
        model: string | null;
        hasApiKey: boolean;
    };
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const AI_URL_PLACEHOLDER = 'https://openrouter.ai/api/v1';
const removeApiKey = ref(false);
const resetRemoveApiKey = () => {
    removeApiKey.value = false;
};
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile"
            description="Update your name and email address"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Your email address is unverified.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button"
                    >Save</Button
                >
            </div>
        </Form>
    </div>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="AI assistant"
            description="Connect an OpenAI-compatible service such as OpenRouter to enhance your handout texts"
        />

        <Form
            v-bind="AiSettingsController.update.form()"
            class="space-y-6"
            :options="{ preserveScroll: true }"
            :reset-on-success="['ai_api_key']"
            @success="resetRemoveApiKey"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="ai_url">URL</Label>
                <Input
                    id="ai_url"
                    type="url"
                    class="mt-1 block w-full"
                    name="ai_url"
                    :default-value="props.aiSettings.url ?? ''"
                    :placeholder="AI_URL_PLACEHOLDER"
                />
                <InputError class="mt-2" :message="errors.ai_url" />
            </div>

            <div class="grid gap-2">
                <Label for="ai_model">Models</Label>
                <Input
                    id="ai_model"
                    class="mt-1 block w-full"
                    name="ai_model"
                    :default-value="props.aiSettings.model ?? ''"
                    placeholder="openai/gpt-4o-mini, meta-llama/llama-3.3-70b-instruct:free"
                    aria-describedby="ai_model-hint"
                />
                <p id="ai_model-hint" class="text-sm text-muted-foreground">
                    Separate several models with commas. If a model is out of
                    credits or rate limited, the next one is tried.
                </p>
                <InputError class="mt-2" :message="errors.ai_model" />
            </div>

            <div class="grid gap-2">
                <Label for="ai_api_key">API key</Label>
                <Input
                    id="ai_api_key"
                    type="password"
                    class="mt-1 block w-full"
                    name="ai_api_key"
                    autocomplete="off"
                    :disabled="removeApiKey"
                    :placeholder="
                        props.aiSettings.hasApiKey
                            ? 'Leave empty to keep the saved key'
                            : 'API key'
                    "
                    aria-describedby="ai_api_key-hint"
                />
                <input
                    type="hidden"
                    name="remove_ai_api_key"
                    :value="removeApiKey ? 1 : 0"
                />
                <p id="ai_api_key-hint" class="text-sm text-muted-foreground">
                    The key is stored encrypted and never shown again.
                    <template v-if="props.aiSettings.hasApiKey">
                        <template v-if="removeApiKey">
                            The saved key will be deleted when you save.
                        </template>
                        <template v-else>A key is saved.</template>
                    </template>
                </p>
                <Button
                    v-if="props.aiSettings.hasApiKey"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="justify-self-start"
                    @click="removeApiKey = !removeApiKey"
                >
                    {{ removeApiKey ? 'Keep saved key' : 'Delete saved key' }}
                </Button>
                <InputError class="mt-2" :message="errors.ai_api_key" />
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-ai-settings-button"
                    >Save</Button
                >
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
