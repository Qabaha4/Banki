import {
    ActivityIcon,
    Download,
    Eye,
    EyeOff,
    Lock,
    Pencil,
    Plus,
    Printer,
    RotateCcw,
    ShieldAlert,
    ShieldCheck,
    ShieldOff,
    Trash2,
} from '@lucide/vue';
import type { Component } from 'vue';

interface ActivityLook {
    icon: Component;
    hue: string;
}

const LOOKS: Record<string, ActivityLook> = {
    created: { icon: Plus, hue: 'hue-green' },
    updated: { icon: Pencil, hue: 'hue-blue' },
    deleted: { icon: Trash2, hue: 'hue-rose' },
    restored: { icon: RotateCcw, hue: 'hue-violet' },
    exported: { icon: Download, hue: 'hue-teal' },
    printed: { icon: Printer, hue: 'hue-teal' },
    passcode_set: { icon: Lock, hue: 'hue-amber' },
    passcode_changed: { icon: Lock, hue: 'hue-amber' },
    passcode_disabled: { icon: ShieldOff, hue: 'hue-amber' },
    passcode_verified: { icon: ShieldCheck, hue: 'hue-amber' },
    passcode_failed: { icon: ShieldAlert, hue: 'hue-rose' },
    dashboard_balance_hidden: { icon: EyeOff, hue: 'hue-teal' },
    dashboard_balance_shown: { icon: Eye, hue: 'hue-teal' },
};

/** The icon and colour of what was done. */
export const activityLook = (action: string): ActivityLook =>
    LOOKS[action] ?? { icon: ActivityIcon, hue: 'hue-teal' };
