<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'Welcome back',
        description: 'Sign in to your GEMS-ALEMS account',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Log in" />

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

        <!-- Status Message -->
        <div
            v-if="status"
            class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
        >
            {{ status }}
        </div>

        <!-- Form Heading -->
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-slate-900">
                Log in
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Enter your credentials to access your account.
            </p>
        </div>

        <!-- Passkey Verification -->
        <div class="mb-5">
            <PasskeyVerify />
        </div>

        <!-- Login Form -->
        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-5">

                <!-- Email -->
                <div class="grid gap-2">
                    <Label
                        for="email"
                        class="font-medium text-slate-700"
                    >
                        Email address
                    </Label>

                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        v-focus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="name@example.com"
                        class="h-11 border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 focus-visible:border-red-700 focus-visible:ring-red-700/20"
                    />

                    <InputError :message="errors.email" />
                </div>

                <!-- Password -->
                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label
                            for="password"
                            class="font-medium text-slate-700"
                        >
                            Password
                        </Label>

                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-xs font-medium text-red-700 hover:text-red-800 hover:underline"
                            :tabindex="5"
                        >
                            Forgot password?
                        </TextLink>
                    </div>

                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                    />

                    <InputError :message="errors.password" />
                </div>

                <!-- Remember Me -->
                <div class="flex items-center">
                    <Label
                        for="remember"
                        class="flex cursor-pointer items-center gap-3 text-sm font-normal text-slate-600"
                    >
                        <Checkbox
                            id="remember"
                            name="remember"
                            :tabindex="3"
                        />

                        Remember me
                    </Label>
                </div>

                <!-- Submit -->
                <Button
                    type="submit"
                    class="mt-1 h-11 w-full bg-red-700 font-semibold text-white shadow-sm transition hover:bg-red-800 focus-visible:ring-red-700/30"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    {{ processing ? 'Signing in...' : 'Sign in' }}
                </Button>
            </div>

            <!-- Registration -->
            <div class="border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
                Don't have an account?

                <TextLink
                    :href="register()"
                    :tabindex="6"
                    class="font-semibold text-red-700 hover:text-red-800 hover:underline"
                >
                    Create an account
                </TextLink>
            </div>
        </Form>
    </div>
</template>
