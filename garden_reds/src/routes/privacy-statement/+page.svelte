<script>

import BottomMenu from '$lib/components/BottomMenu.svelte'


</script>

<div class="flex flex-col touch-none" style="height:100vh;height:100dvh;">

    <main class="p-2 pb-16 overflow-auto flex flex-grow flex-col touch-pan-y" >
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
            <div class="h-16 w-16 mr-2 bg-red-50 text-red-600 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                <i class="fa-solid fa-leaf fa-xl" aria-hidden="true"></i>
            </div>
            Garden Advice Privacy Statement
        </h2>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Who We Are
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            The European Sustainable Use Group (ESUG) is the data controller for the Garden Advice garden mapping app. 
            We are located at Rue de la Science 10, 1000-Brussels, Belgium. 
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            What Personal Information We Collect
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We collect:<br>
            - Your email address (so you can keep access to information you provide us)<br>
            - The location and characteristics of your garden<br>
            - Your observations about wildlife in your garden<br>
            - Technical information about your use of the app, including session data
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            How We Use Your Information
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We use your information to:
        </p>
        <ol class="list-decimal list-inside text-gray-500 dark:text-gray-400 text-sm">
            <li>Provide you with our garden mapping service</li>
            <li>Generate personalised advice about your garden</li>
            <li>Analyse ecosystem services</li>
            <li>Conduct scientific research for nature conservation</li>
            <li>Maintain and improve our service</li>
        </ol>
        
        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Legal Basis for Processing
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We process your data based on:<br>
            - Your consent, which you provide by choosing a privacy tier or accepting the default<br>
            - Scientific research purposes (Article 89 of UK/EU GDPR)<br>
            - Our legitimate interests in providing and improving our service
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Your Privacy Choices
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            You have three options for sharing your garden data:
        </p>
        <p id="private" class="mt-2 text-gray-500 dark:text-gray-400 text-sm">
            <i>1. Private</i><br>
            No information that you provide to us will be made available to anyone except ESUG scientists and programmers. 
            Data is also stored on the Amazon Web Service where the service is implemented. This option is less useful for 
            scientists, because for best scientific practice, data is shared between scientists so that analyses can be 
            independently checked, but it provides you with the highest level of privacy.
        </p>
        <p id="share_scientists" class="mt-2 text-gray-500 dark:text-gray-400 text-sm">
            <i>2. Share with scientists</i> (Default Option)<br>
            The information about your garden will be made available to other scientists in an online database. 
            The exact location of your garden is hidden, but the approximate location is part of the data 
            made available - the garden is identified as being at an undisclosed location within a 10 km by 10 km grid square. 
            Your email address will not be part of the data, therefore the data is anonymous. The online scientific 
            database will be accessible over the internet which means that it may be generally publicly accessible. 
        </p>
        <p id="share_widely" class="mt-2 text-gray-500 dark:text-gray-400 text-sm">
            <i>3. Share More Widely</i><br>
            The information about your garden will be made available to other scientists in an online database, 
            along with the exact location (but not your email address). This could personally identify you because 
            the location of your garden provides obvious clues about your address. This option is most useful for 
            scientists because the whole scientific community can conduct analyses that relate your garden to other 
            features of the nearby landscape.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Data Retention
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We retain your data indefinitely to support long-term scientific research. You can request deletion
            of your data at any time (see Your Rights section).
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            International Data Transfers
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            Your data may be stored and processed:<br>
            - At our hosting service <a href="https://aws.amazon.com/compliance/gdpr-center/" class="text-blue-600 underline">Amazon Web Services which is itself a GDPR-compliant service</a>.<br>
            - On personal computers operated by ESUG members<br>
            - In scientific databases worldwide
        </p>
        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Use of Google Maps service
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            Because we use Google Maps, must inform you of <a href="https://www.google.com/policies/privacy" class="text-blue-600 underline">Google&apos;s Privacy Policy</a>. While we don&apos;t directly share your personal data with Google, using Google Maps on our site allows Google to collect certain usage information.
        </p>
        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Your Rights
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            You have the right to:<br>
            - Access your personal data<br>
            - Correct inaccurate data<br>
            - Request data deletion<br>
            - Withdraw consent<br>
            - Object to processing<br>
            - Request data portability
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            To exercise these rights, contact <redacted />.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Security
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We implement appropriate technical and organisational measures to protect your data, including:<br>
            - Secure authentication via email magic links<br>
            - Access controls<br>
            - Regular security reviews
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Cookies and Tracking
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We use session tracking for authentication purposes. This is necessary for the 
            functioning of the magic link authentication system.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Changes to This Notice
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We may update this privacy notice. Significant changes will be notified to you through the app or via email.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Automated Decision Making
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            While we provide automated garden advice, this does not constitute automated 
            decision-making under GDPR as it does not produce legal or similarly significant effects.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Scientific Research
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            We process data for scientific research purposes under GDPR Article 89, implementing appropriate safeguards including:<br>
            - Data minimization<br>
            - Location anonymization<br>
            - Regular review of research needs vs privacy impact
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Questions or Concerns
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            You have the right to lodge a complaint with a supervisory authority if you believe your data protection rights have been violated.
        </p>

        <p class="mt-4 text-gray-900 dark:text-gray-400 text-sm font-semibold ">
            Last Updated
        </p>
        <p class="mt-1 text-gray-500 dark:text-gray-400 text-sm">
            07/11/2024
        </p>

    </main>
    <BottomMenu page='privacy-statement'/>
</div>