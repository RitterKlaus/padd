<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { dashboard, documentation } from '@/routes';
import { edit as appearance } from '@/routes/appearance';
import { index as handouts } from '@/routes/handouts';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';
import { index as starships } from '@/routes/starships';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Documentation',
                href: documentation(),
            },
        ],
    },
});

const example =
    'Crew on duty:\n- Captain\n- First officer\n----\nEnd of transmission';

const sections = [
    { id: 'about', title: 'What is PADD?' },
    { id: 'account', title: 'Your account' },
    { id: 'handouts', title: 'Handouts' },
    { id: 'padd', title: 'PADD' },
    { id: 'starships', title: 'Starships' },
    { id: 'settings', title: 'Settings' },
    { id: 'troubleshooting', title: 'Troubleshooting' },
];
</script>

<template>
    <Head title="Documentation" />

    <div class="px-4 py-6">
        <Heading
            title="Documentation"
            description="How to use Star Trek PADD"
        />

        <nav aria-label="Contents" class="max-w-2xl rounded-lg border p-4">
            <ul class="space-y-1 text-sm">
                <li v-for="section in sections" :key="section.id">
                    <a
                        :href="`#${section.id}`"
                        class="underline underline-offset-4"
                        >{{ section.title }}</a
                    >
                </li>
            </ul>
        </nav>

        <article
            class="mt-8 max-w-2xl space-y-8 text-sm leading-6 [&_a]:underline [&_a]:underline-offset-4 [&_h3]:font-medium [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-6 [&_section]:scroll-mt-6 [&_section]:space-y-3 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6"
        >
            <section id="about">
                <h2 class="text-lg font-semibold">What is PADD?</h2>
                <p>
                    This app simulates a PADD from Star Trek. It is made for
                    game masters of the roleplaying game Star Trek Adventures
                    who want to prepare handouts for their players.
                </p>
                <p>
                    Write your handouts in advance and show them one after the
                    other on the devices of your players.
                </p>
            </section>

            <section id="account">
                <h2 class="text-lg font-semibold">Your account</h2>
                <h3>Register</h3>
                <ol>
                    <li>Select "Register" on the start page.</li>
                    <li>Enter your name, email address and a password.</li>
                    <li>
                        Open the link in the verification email. You can only
                        use your handouts after your email address is verified.
                    </li>
                </ol>
                <p>
                    If there is no "Register" button, the administrator has
                    disabled registration.
                </p>
                <h3>Forgot your password?</h3>
                <p>
                    Select "Forgot your password?" on the login page. You will
                    receive an email with a link to choose a new password.
                </p>
            </section>

            <section id="handouts">
                <h2 class="text-lg font-semibold">Handouts</h2>
                <p>
                    Open <Link :href="handouts()">Handouts</Link> in the menu to
                    see all your handouts, newest last. Other users, including
                    the administrator, including the administrator, cannot see
                    them in the app. The handout shown on the PADD is visible to
                    everyone who knows your PADD link.
                </p>
                <h3>Create a handout</h3>
                <ol>
                    <li>Select "New handout".</li>
                    <li>
                        Enter a title (up to 300 characters) and a text (up to
                        3000 characters). Both are required.
                    </li>
                    <li>
                        Choose the design for the PADD. The design of the
                        handout you created last is preselected.
                    </li>
                    <li>Select "Save".</li>
                </ol>
                <h3>Format the text</h3>
                <ul>
                    <li>Leave a line empty to start a new paragraph.</li>
                    <li>
                        Start a line with a dash and a space for a list item.
                    </li>
                    <li>
                        Write four dashes on a line of their own for an LCARS
                        bar.
                    </li>
                </ul>
                <p>
                    The buttons above the text field insert the dashes for you.
                    Example:
                </p>
                <pre
                    class="overflow-x-auto rounded-lg border p-4"
                    v-text="example"
                ></pre>
                <h3>Add an image</h3>
                <p>
                    Each handout can have one image (JPG, PNG or WebP, up to 2
                    MB). It is shown below the text. To place it elsewhere,
                    select the "Image" button above the text field. It inserts
                    the tag [image] at the cursor. To remove the image, edit the
                    handout, select "Delete image" and save.
                </p>
                <h3>Edit a handout</h3>
                <p>
                    Select the title or the pencil icon, make your changes and
                    select "Save". "Cancel" discards your changes.
                </p>
                <h3>Delete a handout</h3>
                <p>
                    Select the trash icon and confirm. A deleted handout cannot
                    be restored.
                </p>
            </section>

            <section id="padd">
                <h2 class="text-lg font-semibold">PADD</h2>
                <p>
                    The PADD shows one of your handouts in the LCARS design,
                    without any menus of this app.
                </p>
                <ol>
                    <li>
                        Open the <Link :href="dashboard()">Dashboard</Link> and
                        select "Start PADD" to open it in a new tab.
                    </li>
                    <li>
                        To use the devices of your players, scan the QR code
                        below the button or copy the link and open it there. No
                        login is required, so share it only with your players.
                    </li>
                    <li>
                        Turn on the switch next to a handout to list it on the
                        PADD. If only one handout is listed, the PADD shows it
                        directly; if several are listed, it shows a button for
                        each of them.
                    </li>
                    <li>
                        Select the cast icon next to a handout to show it
                        actively. Within a few seconds, every PADD switches to
                        this handout, even if it is not listed. Only one handout
                        can be shown actively; select the icon again to stop.
                    </li>
                </ol>
                <p>
                    If no handout is listed or shown actively, the PADD displays
                    "Standby". Changes to the handouts in the briefing appear
                    automatically as well.
                </p>
                <p>
                    The "Briefing" button at the top of the PADD always leads
                    back to the actively shown handout or the listed handouts.
                    The "Starships" button next to it shows a button for each of
                    your starships; select one to see its stats. When the
                    briefing changes, the PADD switches back to it. The Picard
                    design has neither button.
                </p>
            </section>

            <section id="starships">
                <h2 class="text-lg font-semibold">Starships</h2>
                <p>
                    Open <Link :href="starships()">Starships</Link> in the menu
                    to keep the stats of your starships at hand. Other users
                    cannot see them in the app.
                </p>
                <ul>
                    <li>
                        Select "New starship" and enter the name, the space
                        frame, the systems, the departments, the power, the
                        scale, the shields and the resistance.
                    </li>
                    <li>
                        Select the name or the pencil icon to change a starship.
                    </li>
                    <li>
                        Select the trash icon and confirm to delete a starship.
                    </li>
                    <li>
                        Turn on the switch "On PADD" to list a starship on the
                        PADD. New starships are not listed until you turn it on.
                    </li>
                </ul>
                <p>
                    Systems are whole numbers from 0 to 20, departments from 0
                    to 10. Scale is a whole number from 1 to 20, power from 0 to
                    50, shields from 0 to 30 and resistance from 0 to 20.
                </p>
                <p>
                    On the PADD, the colors of the systems and departments show
                    how good they are. Systems are low below 7, medium from 7 to
                    9 and high from 10. Departments are low up to 2, medium at 3
                    and 4 and high from 5. Higher values have brighter colors.
                </p>
            </section>

            <section id="settings">
                <h2 class="text-lg font-semibold">Settings</h2>
                <p>Open the menu with your name and select "Settings".</p>
                <ul>
                    <li>
                        <Link :href="profile()">Profile</Link>: change your name
                        and email address. A new email address has to be
                        verified again.
                    </li>
                    <li>
                        <Link :href="security()">Security</Link>: change your
                        password.
                    </li>
                    <li>
                        <Link :href="appearance()">Appearance</Link>: choose the
                        light, dark or system theme.
                    </li>
                </ul>
                <p>
                    You can also delete your account on the profile page. This
                    permanently deletes all your handouts and starships as well.
                </p>
            </section>

            <section id="troubleshooting">
                <h2 class="text-lg font-semibold">Troubleshooting</h2>
                <ul>
                    <li>
                        No verification email? Check your spam folder. You can
                        request a new email on the verification page.
                    </li>
                    <li>
                        Too many login attempts? Wait a minute and try again.
                    </li>
                    <li>
                        Page not found when opening a handout? It was deleted or
                        belongs to another user.
                    </li>
                </ul>
            </section>
        </article>
    </div>
</template>
