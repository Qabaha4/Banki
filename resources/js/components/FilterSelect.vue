<script setup lang="ts">
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useId } from 'vue';

defineProps<{
    label: string;
    options: { value: string; label: string }[];
}>();

const value = defineModel<string>({ required: true });
const id = useId();
</script>

<template>
    <div class="grid min-w-0 gap-1.5">
        <Label :for="id">{{ label }}</Label>
        <Select v-model="value">
            <SelectTrigger :id="id" class="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectContent>
        </Select>
    </div>
</template>
