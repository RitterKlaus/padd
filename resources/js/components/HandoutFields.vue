<script setup lang="ts">
import { Link, useHttp } from "@inertiajs/vue3";
import {
    Check,
    ClipboardPaste,
    ImageIcon,
    List,
    LoaderCircle,
    Minus,
    Sparkles,
    Trash2,
    Undo2,
    X,
} from "@lucide/vue";
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import AiUsageBar from "@/components/AiUsageBar.vue";
import type { AiUsage } from "@/components/AiUsageBar.vue";
import InputError from "@/components/InputError.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Skeleton } from "@/components/ui/skeleton";
import { Textarea } from "@/components/ui/textarea";
import { enhance } from "@/routes/handouts";
import { usage as enhancementUsage } from "@/routes/handouts/enhance";
import { edit as editProfile } from "@/routes/profile";
import type { Handout, ThemeOption } from "@/types";

const props = defineProps<{
    handout?: Pick<Handout, "title" | "body">;
    theme: string;
    themes: ThemeOption[];
    imageUrl?: string | null;
    canEnhance: boolean;
    errors: Partial<Record<string, string>>;
}>();

const selectedTheme = ref(props.theme);

const MAX_BODY_LENGTH = 3000;
const body = ref(props.handout?.body ?? "");

const enhancement = useHttp<{ body: string }, { text: string; model: string }>({
    body: "",
});
const enhancedBody = ref<string | null>(null);
const enhancedByModel = ref<string | null>(null);
const enhancedBodyTooLong = computed(
    () => (enhancedBody.value?.length ?? 0) > MAX_BODY_LENGTH,
);

const usageRequest = useHttp<object, { usage: AiUsage | null }>({});
const usage = ref<AiUsage | null>(null);
const usageLoaded = ref(false);

const loadUsage = () => {
    void usageRequest.get(enhancementUsage.url(), {
        onSuccess: (response) => {
            usage.value = response.usage;
        },
        onFinish: () => {
            usageLoaded.value = true;
        },
    });
};

onMounted(() => {
    if (props.canEnhance) {
        loadUsage();
    }
});

const enhanceStarfleetStyle = () => {
    enhancement.body = body.value;
    enhancement.clearErrors();

    void enhancement.post(enhance.url(), {
        onSuccess: (response) => {
            enhancedBody.value = response.text;
            enhancedByModel.value = response.model;
            loadUsage();
        },
    });
};

const useEnhancedBody = () => {
    if (enhancedBody.value === null || enhancedBodyTooLong.value) {
        return;
    }

    body.value = enhancedBody.value;
    enhancedBody.value = null;
};

const MAX_IMAGE_SIZE = 2 * 1024 * 1024;
const IMAGE_EXTENSIONS: Record<string, string> = {
    "image/jpeg": "jpg",
    "image/png": "png",
    "image/webp": "webp",
};
const imageInput = ref<HTMLInputElement | null>(null);
const imageSelected = ref(false);
const imageRemoved = ref(false);
const imageError = ref<string | null>(null);
const imagePreviewUrl = ref<string | null>(null);
const canReadClipboard =
    typeof navigator !== "undefined" && !!navigator.clipboard?.read;
const hasImage = computed(
    () => imageSelected.value || (!!props.imageUrl && !imageRemoved.value),
);

const showImagePreview = (file: File | null) => {
    if (imagePreviewUrl.value) {
        URL.revokeObjectURL(imagePreviewUrl.value);
    }

    imagePreviewUrl.value = file ? URL.createObjectURL(file) : null;
};

const onImageChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const tooLarge = (input.files?.[0]?.size ?? 0) > MAX_IMAGE_SIZE;

    imageError.value = tooLarge
        ? "The image must not be larger than 2 MB."
        : null;

    if (tooLarge) {
        input.value = "";
    }

    imageSelected.value = !!input.files?.length;
    showImagePreview(input.files?.[0] ?? null);
};

const usePastedImage = async (image: Blob) => {
    const extension = IMAGE_EXTENSIONS[image.type];

    if (!extension) {
        imageError.value =
            "The image in the clipboard must be a JPG, PNG or WebP.";

        return;
    }

    if (image.size > MAX_IMAGE_SIZE) {
        imageError.value = "The image must not be larger than 2 MB.";

        return;
    }

    if (!imageInput.value) {
        return;
    }

    const file = new File([image], `pasted-image.${extension}`, {
        type: image.type,
    });
    const transfer = new DataTransfer();
    transfer.items.add(file);
    imageInput.value.files = transfer.files;

    imageError.value = null;
    imageSelected.value = true;
    showImagePreview(file);
};

const isTextField = (target: EventTarget | null) =>
    target instanceof HTMLTextAreaElement ||
    (target instanceof HTMLInputElement && target.type !== "file") ||
    (target instanceof HTMLElement && target.isContentEditable);

const onPaste = (event: ClipboardEvent) => {
    const data = event.clipboardData;
    const image = Array.from(data?.files ?? []).find((file) =>
        file.type.startsWith("image/"),
    );

    if (
        !image ||
        (isTextField(event.target) && data?.types.includes("text/plain"))
    ) {
        return;
    }

    event.preventDefault();
    void usePastedImage(image);
};

const pasteImageFromClipboard = async () => {
    try {
        for (const item of await navigator.clipboard.read()) {
            const type = item.types.find((itemType) =>
                itemType.startsWith("image/"),
            );

            if (type) {
                await usePastedImage(await item.getType(type));

                return;
            }
        }

        imageError.value = "The clipboard does not contain an image.";
    } catch {
        imageError.value =
            "The clipboard could not be read. Press Ctrl+V to paste the image.";
    }
};

onMounted(() => document.addEventListener("paste", onPaste));

onBeforeUnmount(() => {
    document.removeEventListener("paste", onPaste);
    showImagePreview(null);
});

const textarea = () =>
    document.getElementById("body") as HTMLTextAreaElement | null;

const replaceText = async (
    start: number,
    end: number,
    replacement: string,
    selectReplacement = false,
) => {
    const text =
        body.value.slice(0, start) + replacement + body.value.slice(end);

    if (text.length > MAX_BODY_LENGTH) {
        return;
    }

    body.value = text;
    await nextTick();

    const cursor = start + replacement.length;
    const element = textarea();
    element?.focus();
    element?.setSelectionRange(selectReplacement ? start : cursor, cursor);
};

const insertList = () => {
    const element = textarea();

    if (!element) {
        return;
    }

    const { selectionStart, selectionEnd } = element;
    const text = body.value;
    const start = text.slice(0, selectionStart).lastIndexOf("\n") + 1;
    const lastSelected =
        selectionEnd > selectionStart && text[selectionEnd - 1] === "\n"
            ? selectionEnd - 1
            : selectionEnd;
    const lineEnd = text.indexOf("\n", lastSelected);
    const end = lineEnd === -1 ? text.length : lineEnd;
    const lines = text.slice(start, end).split("\n");

    const replacement = lines
        .map((line) =>
            /^\s*-\s/.test(line) || (lines.length > 1 && !line.trim())
                ? line
                : `- ${line}`,
        )
        .join("\n");

    void replaceText(start, end, replacement, lines.length > 1);
};

const insertLine = (line: string) => {
    const element = textarea();

    if (!element) {
        return;
    }

    const { selectionEnd } = element;
    const before = body.value.slice(0, selectionEnd);
    const after = body.value.slice(selectionEnd);
    const prefix = before === "" || before.endsWith("\n") ? "" : "\n";
    const suffix = after.startsWith("\n") ? "" : "\n";

    void replaceText(selectionEnd, selectionEnd, `${prefix}${line}${suffix}`);
};
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-2">
            <Label for="title">Title</Label>
            <Input
                id="title"
                name="title"
                :default-value="handout?.title"
                required
                maxlength="300"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-2">
            <Label for="theme">Design</Label>
            <input type="hidden" name="theme" :value="selectedTheme" />
            <Select v-model="selectedTheme">
                <SelectTrigger id="theme" class="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in themes"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="errors.theme" />
        </div>

        <div class="grid gap-2">
            <Label for="body">Text</Label>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="insertList"
                >
                    <List /> List
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="insertLine('----')"
                >
                    <Minus /> LCARS bar
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!hasImage"
                    @click="insertLine('[image]')"
                >
                    <ImageIcon /> Image
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="
                        !canEnhance || !body.trim() || enhancement.processing
                    "
                    @click="enhanceStarfleetStyle"
                >
                    <LoaderCircle
                        v-if="enhancement.processing"
                        class="animate-spin"
                    />
                    <Sparkles v-else />
                    Enhance the Starfleet style
                </Button>
            </div>
            <template v-if="canEnhance">
                <Skeleton v-if="!usageLoaded" class="h-2 w-full" />
                <AiUsageBar v-else-if="usage" :usage="usage" />
            </template>
            <p v-else class="text-sm text-muted-foreground">
                To enhance the text with AI, set up an AI service in your
                <Link
                    :href="editProfile()"
                    class="text-foreground underline underline-offset-4"
                    >profile settings</Link
                >.
            </p>
            <Textarea
                id="body"
                v-model="body"
                name="body"
                required
                :maxlength="MAX_BODY_LENGTH"
                rows="15"
                aria-describedby="body-hint"
            />
            <p id="body-hint" class="text-sm text-muted-foreground">
                Maximum 3000 characters. Start a line with "- " for a list item.
                A line with "----" becomes an LCARS bar. "[image]" places the
                image, otherwise it is shown below the text.
            </p>
            <InputError :message="errors.body" />
            <InputError :message="enhancement.errors.body" />
        </div>

        <div v-if="enhancedBody !== null" class="grid gap-2">
            <Label for="enhanced-body">Enhanced text</Label>
            <Textarea
                id="enhanced-body"
                v-model="enhancedBody"
                rows="15"
                aria-describedby="enhanced-body-hint"
            />
            <p id="enhanced-body-hint" class="text-sm text-muted-foreground">
                Suggestion of {{ enhancedByModel }}. You can change it before
                you use it.
            </p>
            <InputError
                v-if="enhancedBodyTooLong"
                message="The text is longer than 3000 characters. Please shorten it before you use it."
            />
            <div class="flex gap-2">
                <Button
                    type="button"
                    size="sm"
                    :disabled="enhancedBodyTooLong"
                    @click="useEnhancedBody"
                >
                    <Check /> Use this text
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="enhancedBody = null"
                >
                    <X /> Discard
                </Button>
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="image">Image</Label>
            <template v-if="imageUrl">
                <input
                    type="hidden"
                    name="remove_image"
                    :value="imageRemoved ? 1 : 0"
                />
                <img
                    v-if="!imageRemoved"
                    :src="imageUrl"
                    alt="Current image of this handout"
                    class="max-h-48 max-w-full justify-self-start rounded-lg border"
                />
                <p v-else class="text-sm text-muted-foreground">
                    The image will be deleted when you save.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="justify-self-start"
                    @click="imageRemoved = !imageRemoved"
                >
                    <template v-if="imageRemoved">
                        <Undo2 /> Keep image
                    </template>
                    <template v-else><Trash2 /> Delete image</template>
                </Button>
            </template>
            <input
                id="image"
                ref="imageInput"
                name="image"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                aria-describedby="image-hint"
                class="w-full rounded-md border border-input px-3 py-2 text-sm file:mr-3 file:font-medium"
                @change="onImageChange"
            />
            <Button
                v-if="canReadClipboard"
                type="button"
                variant="outline"
                size="sm"
                class="justify-self-start"
                @click="pasteImageFromClipboard"
            >
                <ClipboardPaste /> Paste image from clipboard
            </Button>
            <img
                v-if="imagePreviewUrl"
                :src="imagePreviewUrl"
                alt="Selected image"
                class="max-h-48 max-w-full justify-self-start rounded-lg border"
            />
            <p id="image-hint" class="text-sm text-muted-foreground">
                JPG, PNG or WebP, maximum 2 MB. You can also paste an image with
                Ctrl+V.
                <template v-if="imageUrl">
                    A new image replaces the current one.
                </template>
            </p>
            <InputError :message="imageError ?? errors.image" />
        </div>
    </div>
</template>
