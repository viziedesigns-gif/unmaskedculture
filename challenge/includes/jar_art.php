<?php if (!defined('SESSION_NAME')) { http_response_code(404); exit; } ?>
<svg viewBox="0 0 440 354" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="jar-art">
    <defs>
        <radialGradient id="sun" cx=".45" cy=".32" r=".71">
            <stop stop-color="#fffdf1"/><stop offset=".58" stop-color="#f8eaca"/><stop offset="1" stop-color="#ecd7b4" stop-opacity=".18"/>
        </radialGradient>
        <radialGradient id="shade">
            <stop stop-color="#573d1f" stop-opacity=".35"/><stop offset="1" stop-color="#886d49" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="laurel" x2=".8" y2="1">
            <stop stop-color="#bcc6a1"/><stop offset=".5" stop-color="#879c7b"/><stop offset="1" stop-color="#58745f"/>
        </linearGradient>
        <linearGradient id="gold">
            <stop stop-color="#86511b"/><stop offset=".19" stop-color="#d2a458"/><stop offset=".36" stop-color="#ffedb8"/>
            <stop offset=".55" stop-color="#c0882f"/><stop offset=".76" stop-color="#f2ca78"/><stop offset="1" stop-color="#916124"/>
        </linearGradient>
        <linearGradient id="oak">
            <stop stop-color="#80512f"/><stop offset=".06" stop-color="#b77943"/><stop offset=".23" stop-color="#ebbe80"/>
            <stop offset=".49" stop-color="#cd9458"/><stop offset=".78" stop-color="#ae6b38"/><stop offset=".94" stop-color="#7e4526"/><stop offset="1" stop-color="#af7847"/>
        </linearGradient>
        <linearGradient id="grain" x1="0" y1="0" x2=".9" y2=".45">
            <stop stop-color="#f9dea7"/><stop offset="1" stop-color="#bf8049"/>
        </linearGradient>
        <linearGradient id="glass">
            <stop stop-color="#566f5e" stop-opacity=".6"/><stop offset=".025" stop-color="#efeed9" stop-opacity=".86"/>
            <stop offset=".06" stop-color="#8da598" stop-opacity=".45"/><stop offset=".14" stop-color="#eff6e9" stop-opacity=".55"/>
            <stop offset=".34" stop-color="#fffff9" stop-opacity=".51"/><stop offset=".62" stop-color="#dbe6cd" stop-opacity=".24"/>
            <stop offset=".81" stop-color="#a8bb9d" stop-opacity=".36"/><stop offset=".94" stop-color="#738d7b" stop-opacity=".51"/>
            <stop offset=".98" stop-color="#feffef" stop-opacity=".9"/><stop offset="1" stop-color="#698572" stop-opacity=".8"/>
        </linearGradient>
        <linearGradient id="gloss" x1="0" x2=".1" y2="1">
            <stop stop-color="white" stop-opacity=".97"/><stop offset=".69" stop-color="white" stop-opacity=".22"/><stop offset="1" stop-color="white" stop-opacity="0"/>
        </linearGradient>
        <linearGradient id="foot" x2="0" y2="1">
            <stop stop-color="#658473" stop-opacity="0"/><stop offset=".53" stop-color="#537360" stop-opacity=".32"/>
            <stop offset=".83" stop-color="#ffffed" stop-opacity=".75"/><stop offset="1" stop-color="#ad9056" stop-opacity=".69"/>
        </linearGradient>
        <linearGradient id="ribbon">
            <stop stop-color="#192e27"/><stop offset=".23" stop-color="#587765"/><stop offset=".68" stop-color="#2a493c"/><stop offset="1" stop-color="#152d25"/>
        </linearGradient>
        <path id="silhouette" d="M151 82 Q154 101 139 110 C108 128 102 147 104 190 L111 274 Q112 304 142 311 C174 320 266 320 298 311 Q328 304 329 274 L336 190 C338 147 332 128 301 110 Q286 101 289 82 Q220 92 151 82Z"/>
        <clipPath id="inside"><path d="M159 81 L159 100 C158 117 112 118 114 184 L121 272 Q122 294 152 300 Q220 312 288 300 Q318 294 319 272 L326 184 C328 118 282 117 281 100 L281 81Z"/></clipPath>
        <g id="leaf">
            <path d="M0 0Q-23 -24 4 -57Q20 -21 0 0" fill="url(#laurel)"/>
            <path d="M0 0Q-4 -19 3 -48" fill="none" stroke="#e0ddbc" stroke-width="1"/>
        </g>
        <g id="branch">
            <path d="M137 299 Q64 246 58 153 M99 264 Q72 251 49 233 M78 226 L87 196 M116 280 L107 239" fill="none" stroke="#829475" stroke-width="1.6"/>
            <use href="#leaf" transform="translate(60 173) rotate(-12) scale(.86 1.12)"/>
            <use href="#leaf" transform="translate(66 196) rotate(21) scale(.78 .91)"/>
            <use href="#leaf" transform="translate(76 222) rotate(-48) scale(1.12 1.24)"/>
            <use href="#leaf" transform="translate(80 219) rotate(13) scale(.88 .95)"/>
            <use href="#leaf" transform="translate(83 256) rotate(-65) scale(1.04 1.2)"/>
            <use href="#leaf" transform="translate(112 265) rotate(-14) scale(.83 .96)"/>
            <use href="#leaf" transform="translate(130 294) rotate(-79) scale(1.2 1.53)"/>
        </g>
        <path id="glint" d="M0 -11Q1 -1 8 0Q1 1 0 11Q-1 1 -8 0Q-1 -1 0 -11" fill="#c6a157"/>
        <g id="fold">
            <path d="M-34 -18 L33 -18 35 18 32 21 -33 21Z" fill="#64462e" opacity=".28"/>
            <rect x="-34" y="-20" width="68" height="39" rx="3" fill="currentColor" stroke="#896c4d" stroke-opacity=".36"/>
            <path d="M-33 18L0 -5 33 18" fill="#fffdf4" fill-opacity=".24" stroke="#866944" stroke-opacity=".22"/>
            <path d="M-33 -17 L-3 7 Q0 10 4 7 L33 -17" fill="#654424" opacity=".2"/>
            <path d="M-33 -19 L-3 4 Q0 6 3 4 L33 -19" fill="currentColor"/>
            <path d="M-33 -19 L-3 4 Q0 6 3 4 L33 -19Z" fill="#fffdf4" fill-opacity=".4" stroke="white" stroke-opacity=".6"/>
            <circle cy="3" r="3.3" fill="url(#gold)"/>
        </g>
    </defs>

    <circle cx="220" cy="174" r="147" fill="url(#sun)"/>
    <path d="M72 229A158 158 0 0 1 169 25M271 25A158 158 0 0 1 368 229" fill="none" stroke="#ccac72" stroke-width=".8" opacity=".55"/>
    <ellipse cx="229" cy="313" rx="184" ry="24" fill="url(#shade)" opacity=".68"/>
    <g opacity=".83">
        <use href="#branch"/>
        <use href="#branch" transform="translate(443 1) scale(-1 1) rotate(9 137 299)"/>
    </g>
    <g class="jar-starlight">
        <use href="#glint" x="92" y="95"/><use href="#glint" transform="translate(68 74) scale(.54)"/>
        <use href="#glint" transform="translate(349 112) scale(1.14)"/><use href="#glint" transform="translate(382 85) scale(.66)"/>
        <path d="M104 51a2 2 0 1 1 0 .01M327 66a2.2 2.2 0 1 1 0 .01M362 134a2 2 0 1 1 0 .01" fill="#d0a96e"/>
    </g>
    <ellipse cx="220" cy="311" rx="122" ry="14" fill="url(#shade)"/>
    <use href="#silhouette" fill="url(#glass)" stroke="#9d9e83" stroke-width="1.5"/>
    <ellipse cx="220" cy="289" rx="94" ry="17" fill="#8e895e" opacity=".19"/>
    <ellipse cx="220" cy="291" rx="88" ry="11" fill="#fff7e3" opacity=".71"/>
    <path d="M118 267 Q121 295 148 299 Q220 312 292 299 Q319 295 322 267L323 282 Q317 309 289 311 Q220 320 151 311 Q123 309 117 282Z" fill="url(#foot)"/>
    <g clip-path="url(#inside)" id="jarLetters"></g>
    <g opacity=".32"><use href="#silhouette" fill="url(#glass)"/></g>
    <path d="M162 106 C155 131 119 108 119 187 L124 257 Q129 271 134 260 L133 166 C133 129 161 130 162 106" fill="url(#gloss)"/>
    <path d="M147 142 Q135 152 143 233" fill="none" stroke="#fff" stroke-opacity=".48" stroke-width="3.5" stroke-linecap="round"/>
    <path d="M290 115 Q330 132 325 186 L318 251" fill="none" stroke="url(#gloss)" stroke-width="5" stroke-linecap="round"/>
    <path d="M294 132 Q315 145 313 175" fill="none" stroke="#fffbe8" stroke-opacity=".67" stroke-width="3" stroke-linecap="round"/>
    <path d="M123 288 Q128 301 150 305 Q192 314 255 310 M287 306 Q312 302 317 288" fill="none" stroke="#fffefa" stroke-width="3" stroke-linecap="round"/>
    <!-- Gilded joins follow the curved shoulders and foot. -->
    <g fill="none" stroke="url(#gold)" stroke-linejoin="round" stroke-linecap="round">
        <path stroke-width="3.1" d="M328 137L313 158 292 164 280 185 260 202 266 219 260 241 264 253 249 266 242 286 212 304 204 317"/>
        <path stroke-width="1.7" d="M291 165L279 157 267 135 256 132M263 248L289 242 300 227 310 226 331 214M243 285L262 291 272 309 281 314"/>
        <path stroke-width="2.35" d="M107 224L131 232 138 250 161 267 155 281 161 296 151 313"/>
        <path stroke-width="1.4" d="M161 267L185 264 196 247 208 244M131 232L152 210 152 192"/>
    </g>
    <g id="jarFlight"></g>
    <ellipse cx="220" cy="83" rx="77" ry="12" fill="#a69572" stroke="#9d8551"/>
    <ellipse cx="220" cy="81" rx="72" ry="10" fill="#514027"/>
    <g id="jarLid">
        <path d="M145 55 H295 V80 C295 96 145 96 145 80Z" fill="url(#oak)" stroke="#956432"/>
        <path d="M146 74C146 90 294 90 294 74" fill="none" stroke="#512a15" opacity=".5" stroke-width="3"/>
        <path d="M141 46 H299V69 C299 85 141 85 141 69Z" fill="url(#oak)" stroke="#9c6235"/>
        <g fill="none" stroke="#855024" opacity=".4">
            <path d="M144 53Q178 70 270 59L296 54M144 59 Q158 69 206 66 T298 58M147 67Q167 77 213 71T298 65M175 73Q215 79 249 72"/>
            <path d="M161 64q21 -1 31 4q-26 2 -31 -4M231 64q16 -3 37 -1q-32 5 -37 1"/>
        </g>
        <ellipse cx="220" cy="46" rx="79" ry="13" fill="url(#grain)" stroke="#bb874d"/>
        <ellipse cx="220" cy="45" rx="70" ry="9" fill="none" stroke="#9b622f" opacity=".48"/>
        <ellipse cx="218" cy="44" rx="59" ry="6.7" fill="none" stroke="#ffe4ae" opacity=".53"/>
        <path d="M141 66 C141 82 299 82 299 66" fill="none" stroke="url(#gold)" stroke-width="5"/>
        <path d="M141 48 C143 63 294 64 299 48" fill="none" stroke="#ffedc3" stroke-width="1.5" opacity=".78"/>
    </g>
    <path d="M144 85 Q220 102 296 85 L293 99Q220 115 147 99Z" fill="url(#ribbon)" stroke="#365544"/>
    <path d="M147 96 Q220 112 293 96" fill="none" stroke="url(#gold)" stroke-width="1.6"/>
    <path d="M197 103 L219 137 243 103" fill="none" stroke="url(#gold)" stroke-width="2.5"/>
    <g id="jarSeal">
        <circle cx="221" cy="153" r="25" fill="#443921" opacity=".21"/>
        <circle cx="220" cy="150" r="25" fill="url(#gold)" stroke="#926427"/>
        <circle cx="220" cy="150" r="21.5" fill="#26453b" stroke="#f8dfa2"/>
        <g stroke="#f9da94" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <path d="M220 163Q217 151 225 144 M219 155Q217 149 213 148"/>
            <path d="M219 154Q207 154 207 144Q216 144 219 154M221 150Q219 140 232 137Q231 149 221 150" fill="#e2bd70"/>
        </g>
    </g>
</svg>
