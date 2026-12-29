<!-- EASYDOC FLOATING AI -->

<style>
.easydoc-ai-button{
    position:fixed;
    right:25px;
    bottom:25px;
    width:58px;
    height:58px;
    border:none;
    border-radius:50%;
    background:var(--teal,#0a8f83);
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    box-shadow:0 8px 25px rgba(0,0,0,.18);
    z-index:1500;
    transition:.2s ease;
}

.easydoc-ai-button:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 30px rgba(0,0,0,.22);
}

.easydoc-ai-button svg{
    width:27px;
    height:27px;
}

.easydoc-ai-window{
    position:fixed;
    right:25px;
    bottom:95px;
    width:360px;
    max-width:calc(100vw - 30px);
    height:520px;
    max-height:calc(100vh - 120px);
    background:#fff;
    border:1px solid #e4ecec;
    border-radius:18px;
    box-shadow:0 18px 45px rgba(15,32,42,.2);
    display:none;
    flex-direction:column;
    overflow:hidden;
    z-index:1500;
}

.easydoc-ai-window.open{
    display:flex;
}

.easydoc-ai-header{
    padding:15px 16px;
    background:#0a8f83;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:space-between;
}

.easydoc-ai-header-left{
    display:flex;
    align-items:center;
    gap:10px;
}

.easydoc-ai-avatar{
    width:34px;
    height:34px;
    border-radius:50%;
    background:rgba(255,255,255,.16);
    display:flex;
    align-items:center;
    justify-content:center;
}

.easydoc-ai-avatar svg{
    width:19px;
    height:19px;
}

.easydoc-ai-title{
    font-size:14px;
    font-weight:700;
}

.easydoc-ai-status{
    font-size:10px;
    opacity:.8;
    margin-top:2px;
}

.easydoc-ai-close{
    width:32px;
    height:32px;
    border:none;
    border-radius:8px;
    background:transparent;
    color:#fff;
    font-size:22px;
    cursor:pointer;
}

.easydoc-ai-close:hover{
    background:rgba(255,255,255,.12);
}

.easydoc-ai-messages{
    flex:1;
    overflow-y:auto;
    padding:16px;
    background:#f7faf9;
}

.easydoc-ai-message{
    display:flex;
    margin-bottom:12px;
}

.easydoc-ai-message.user{
    justify-content:flex-end;
}

.easydoc-ai-bubble{
    max-width:82%;
    padding:10px 12px;
    border-radius:13px;
    font-size:12.5px;
    line-height:1.55;
    word-break:break-word;
}

.easydoc-ai-message.bot .easydoc-ai-bubble{
    background:#fff;
    color:#183b5a;
    border:1px solid #e4ecec;
    border-top-left-radius:5px;
}

.easydoc-ai-message.user .easydoc-ai-bubble{
    background:#0a8f83;
    color:#fff;
    border-top-right-radius:5px;
}

.easydoc-ai-typing{
    display:inline-flex;
    gap:4px;
    align-items:center;
}

.easydoc-ai-typing span{
    width:5px;
    height:5px;
    border-radius:50%;
    background:#8aa5a7;
    animation:easydocTyping 1s infinite ease-in-out;
}

.easydoc-ai-typing span:nth-child(2){
    animation-delay:.15s;
}

.easydoc-ai-typing span:nth-child(3){
    animation-delay:.3s;
}

@keyframes easydocTyping{
    0%,80%,100%{
        opacity:.3;
        transform:translateY(0);
    }

    40%{
        opacity:1;
        transform:translateY(-3px);
    }
}

.easydoc-ai-input-area{
    padding:12px;
    background:#fff;
    border-top:1px solid #e7eeee;
}

.easydoc-ai-input-wrap{
    display:flex;
    align-items:center;
    gap:8px;
    border:1px solid #d5e2e3;
    border-radius:12px;
    padding:5px 6px 5px 12px;
    background:#fff;
}

.easydoc-ai-input{
    flex:1;
    border:none;
    outline:none;
    font-family:inherit;
    font-size:12.5px;
    color:#183b5a;
    min-width:0;
}

.easydoc-ai-input::placeholder{
    color:#9aaeb0;
}

.easydoc-ai-send{
    width:34px;
    height:34px;
    border:none;
    border-radius:9px;
    background:#0a8f83;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    flex:0 0 34px;
}

.easydoc-ai-send:disabled{
    opacity:.5;
    cursor:not-allowed;
}

.easydoc-ai-send svg{
    width:16px;
    height:16px;
}

.easydoc-ai-suggestions{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    margin-top:9px;
}

.easydoc-ai-suggestion{
    border:1px solid #d6e5e5;
    background:#fff;
    color:#356568;
    border-radius:20px;
    padding:6px 9px;
    font-size:10.5px;
    cursor:pointer;
}

.easydoc-ai-suggestion:hover{
    border-color:#0a8f83;
    color:#0a8f83;
}

@media(max-width:600px){

    .easydoc-ai-button{
        right:16px;
        bottom:18px;
    }

    .easydoc-ai-window{
        right:15px;
        bottom:85px;
        width:calc(100vw - 30px);
        height:500px;
    }

}
</style>


<button
    type="button"
    class="easydoc-ai-button"
    id="easydocAiButton"
    aria-label="Open EasyDoc AI"
>

    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path d="M12 3a8 8 0 0 0-8 8v4a3 3 0 0 0 3 3h1v-5H6v-2a6 6 0 0 1 12 0v2h-2v5h1a3 3 0 0 0 3-3v-4a8 8 0 0 0-8-8z"/>
        <path d="M12 21h2"/>
    </svg>

</button>


<div
    class="easydoc-ai-window"
    id="easydocAiWindow"
>

    <div class="easydoc-ai-header">

        <div class="easydoc-ai-header-left">

            <div class="easydoc-ai-avatar">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M12 3a8 8 0 0 0-8 8v4a3 3 0 0 0 3 3h1v-5H6v-2a6 6 0 0 1 12 0v2h-2v5h1a3 3 0 0 0 3-3v-4a8 8 0 0 0-8-8z"/>
                    <path d="M9 11h.01M15 11h.01M9 15c1.5 1 4.5 1 6 0"/>
                </svg>

            </div>

            <div>

                <div class="easydoc-ai-title">
                    EasyDoc AI
                </div>

                <div class="easydoc-ai-status">
                    Online • Ready to help
                </div>

            </div>

        </div>


        <button
            type="button"
            class="easydoc-ai-close"
            id="easydocAiClose"
            aria-label="Close EasyDoc AI"
        >
            ×
        </button>

    </div>


    <div
        class="easydoc-ai-messages"
        id="easydocAiMessages"
    >

        <div class="easydoc-ai-message bot">

            <div class="easydoc-ai-bubble">
                Hi! 👋 I'm EasyDoc AI. How can I help you today?
            </div>

        </div>

    </div>


    <div class="easydoc-ai-input-area">

        <div class="easydoc-ai-input-wrap">

            <input
                type="text"
                id="easydocAiInput"
                class="easydoc-ai-input"
                placeholder="Ask me anything..."
                autocomplete="off"
            >

            <button
                type="button"
                id="easydocAiSend"
                class="easydoc-ai-send"
                aria-label="Send"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M22 2L11 13"/>
                    <path d="M22 2L15 22L11 13L2 9L22 2z"/>
                </svg>

            </button>

        </div>


        <div class="easydoc-ai-suggestions" id="easydocAiSuggestions">
            <?php
            // Fetch active prompts directly if DB is available, or let client-side fetch them
            $defaultSuggestions = [];
            try {
                if (function_exists('getDB')) {
                    $activePromptsStmt = getDB()->query("SELECT question_text FROM chatbot_prompts WHERE is_active = 1 ORDER BY id ASC");
                    $defaultSuggestions = $activePromptsStmt->fetchAll(PDO::FETCH_COLUMN);
                }
            } catch (Throwable $e) {}

            if (empty($defaultSuggestions)) {
                $defaultSuggestions = [
                    'When is my next appointment?',
                    'What services are available?',
                    'How do I book an appointment?',
                    'Find a clinic near me'
                ];
            }

            foreach ($defaultSuggestions as $qText):
            ?>
            <button
                type="button"
                class="easydoc-ai-suggestion"
                data-question="<?php echo htmlspecialchars($qText); ?>"
            >
                <?php echo htmlspecialchars($qText); ?>
            </button>
            <?php endforeach; ?>
        </div>

    </div>

</div>


<script>

(function(){

    const button=
        document.getElementById(
            'easydocAiButton'
        );

    const windowEl=
        document.getElementById(
            'easydocAiWindow'
        );

    const closeButton=
        document.getElementById(
            'easydocAiClose'
        );

    const messages=
        document.getElementById(
            'easydocAiMessages'
        );

    const input=
        document.getElementById(
            'easydocAiInput'
        );

    const sendButton=
        document.getElementById(
            'easydocAiSend'
        );

    const suggestionButtons=
        document.querySelectorAll(
            '.easydoc-ai-suggestion'
        );


    if(
        !button||
        !windowEl||
        !closeButton||
        !messages||
        !input||
        !sendButton
    ){
        return;
    }


    function openAI(){

        windowEl.classList.add('open');

        setTimeout(
            function(){
                input.focus();
            },
            100
        );

    }


    function closeAI(){

        windowEl.classList.remove('open');

    }


    function scrollMessages(){

        messages.scrollTop=
            messages.scrollHeight;

    }


    function escapeHtml(value){

        return String(value??'')
            .replaceAll('&','&amp;')
            .replaceAll('<','&lt;')
            .replaceAll('>','&gt;')
            .replaceAll('"','&quot;')
            .replaceAll("'","&#039;");

    }


    function addMessage(
        text,
        type
    ){

        const message=
            document.createElement('div');

        message.className=
            'easydoc-ai-message '+
            type;


        const bubble=
            document.createElement('div');

        bubble.className=
            'easydoc-ai-bubble';


        bubble.innerHTML=
            escapeHtml(text)
                .replaceAll(
                    '\n',
                    '<br>'
                );


        message.appendChild(bubble);

        messages.appendChild(message);

        scrollMessages();

    }


    function showTyping(){

        const message=
            document.createElement('div');

        message.className=
            'easydoc-ai-message bot';

        message.id=
            'easydocAiTyping';


        message.innerHTML=`
            <div class="easydoc-ai-bubble">
                <div class="easydoc-ai-typing">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        `;

        messages.appendChild(message);

        scrollMessages();

    }


    function removeTyping(){

        const typing=
            document.getElementById(
                'easydocAiTyping'
            );

        if(typing){
            typing.remove();
        }

    }


    let userLatitude=null;
    let userLongitude=null;

    let conversationId=
    sessionStorage.getItem('easydoc_ai_conversation_id');

    if(!conversationId){
        conversationId=
        'chat-'+
        Date.now()+
        '-'+
        Math.random().toString(36).substring(2,10);
    sessionStorage.setItem(
            'easydoc_ai_conversation_id',
        conversationId

    );
    
}

    function needsLocation(text){
        const value=String(text||'').toLowerCase();
        return /\b(near me|nearby|closest|nearest|distance|how far|kilometers?|km)\b/.test(value);
    }

    function getUserLocation(){
        return new Promise(resolve=>{
            if(!navigator.geolocation){
                resolve(false);
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function(position){
                    userLatitude=position.coords.latitude;
                    userLongitude=position.coords.longitude;
                    resolve(true);
                },
                function(){resolve(false);},
                {enableHighAccuracy:true,timeout:8000,maximumAge:300000}
            );
        });
    }

    async function sendMessage(
        messageText=null
    ){

        const text=
            (
                messageText||
                input.value||
                ''
            ).trim();


        if(!text){
            return;
        }


        addMessage(
            text,
            'user'
        );


        input.value='';

        sendButton.disabled=true;

        showTyping();

        try{
            if(needsLocation(text)&&userLatitude===null){
                await getUserLocation();
            }

            const requestBody={message:text,conversation_id:conversationId};
            if(userLatitude!==null&&userLongitude!==null){
                requestBody.latitude=userLatitude;
                requestBody.longitude=userLongitude;
            }

            const response=await fetch('../api/aiassistant.php',{
                method:'POST',
                headers:{
                    'Content-Type':'application/json',
                    'Accept':'application/json'
                },
                body:JSON.stringify(requestBody)
            });


            const data=
                await response.json();


            removeTyping();


            if(
                data&&
                data.success&&
                data.message
            ){

                addMessage(
                    data.message,
                    'bot'
                );

            }else{

                addMessage(
                    data?.message||
                    'Sorry, I was unable to process your question.',
                    'bot'
                );

            }


        }catch(error){

            removeTyping();

            console.error(
                'EasyDoc AI error:',
                error
            );


            addMessage(
                'Sorry, something went wrong. Please try again.',
                'bot'
            );

        }finally{

            sendButton.disabled=false;

            input.focus();

        }

    }


    button.addEventListener(
        'click',
        function(e){

            e.stopPropagation();

            if(
                windowEl.classList.contains('open')
            ){
                closeAI();
            }else{
                openAI();
            }

        }
    );


    closeButton.addEventListener(
        'click',
        function(){

            closeAI();

        }
    );


    sendButton.addEventListener(
        'click',
        function(){

            sendMessage();

        }
    );


    input.addEventListener(
        'keydown',
        function(e){

            if(e.key==='Enter'){

                e.preventDefault();

                sendMessage();

            }

        }
    );


    // Event delegation for suggestion buttons (works for dynamically rendered suggestions)
    const suggestionsContainer = document.getElementById('easydocAiSuggestions');
    if (suggestionsContainer) {
        suggestionsContainer.addEventListener('click', function(e) {
            const btn = e.target.closest('.easydoc-ai-suggestion');
            if (btn) {
                const question = btn.dataset.question || btn.textContent.trim();
                if (question) {
                    sendMessage(question);
                }
            }
        });
    }

    // Dynamic prompt loader from api/aiassistant.php
    async function loadActivePrompts() {
        try {
            const res = await fetch('../api/aiassistant.php?action=get_prompts', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data && data.success && Array.isArray(data.prompts) && suggestionsContainer) {
                if (data.prompts.length > 0) {
                    suggestionsContainer.innerHTML = '';
                    data.prompts.forEach(function(item) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'easydoc-ai-suggestion';
                        btn.dataset.question = item.question_text;
                        btn.textContent = item.question_text;
                        suggestionsContainer.appendChild(btn);
                    });
                }
            }
        } catch (err) {
            // Silently retain fallback suggestions
        }
    }

    loadActivePrompts();


    document.addEventListener(
        'keydown',
        function(e){

            if(
                e.key==='Escape'&&
                windowEl.classList.contains('open')
            ){

                closeAI();

            }

        }
    );

})();

</script>