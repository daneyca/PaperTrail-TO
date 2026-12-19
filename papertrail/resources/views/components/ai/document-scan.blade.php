@props(['tool', 'title'])

<div class="ai-completeness-loading ai-document-scan" data-ai-{{ $tool }}-loading role="status" aria-atomic="true">
    <svg class="ai-document-scan__scene" viewBox="0 0 360 216" fill="none" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="scan-{{ $tool }}-glass" x2="1" y2="1">
                <stop stop-color="currentColor" stop-opacity=".38"/>
                <stop offset=".48" stop-color="#297aff" stop-opacity=".14"/>
                <stop offset="1" stop-color="currentColor" stop-opacity=".26"/>
            </linearGradient>
            <linearGradient id="scan-{{ $tool }}-light" x2="0" y2="1">
                <stop stop-color="currentColor" stop-opacity="0"/>
                <stop offset="1" stop-color="currentColor" stop-opacity=".45"/>
            </linearGradient>
            <linearGradient id="scan-{{ $tool }}-beam">
                <stop stop-color="currentColor" stop-opacity="0"/>
                <stop offset=".24" stop-color="currentColor"/>
                <stop offset=".5" stop-color="white"/>
                <stop offset=".76" stop-color="currentColor"/>
                <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
            </linearGradient>
            <radialGradient id="scan-{{ $tool }}-base">
                <stop stop-color="currentColor" stop-opacity=".9"/>
                <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
            </radialGradient>
        </defs>

        <g stroke="currentColor">
            <ellipse cx="180" cy="185" rx="110" ry="21" stroke-dasharray="2 6" opacity=".38"/>
            <ellipse cx="180" cy="185" rx="92" ry="16" opacity=".4"/>
            <ellipse cx="180" cy="185" rx="73" ry="11" stroke-width="1.5" opacity=".75"/>
            <ellipse cx="180" cy="185" rx="57" ry="8" fill="url(#scan-{{ $tool }}-base)" opacity=".65"/>
        </g>
        <path d="M103 83H257L218 185Q180 194 142 185Z" fill="url(#scan-{{ $tool }}-light)"/>
        <path d="M122 93 160 185H200L238 93" fill="url(#scan-{{ $tool }}-light)"/>

        <g stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".8">
            <path d="M93 44V26H111 M249 26H267V44 M93 130V148H111 M249 148H267V130"/>
            <path d="M59 71h6m-3-3v6 M292 115h6m-3-3v6 M278 55h4 M76 121h4" opacity=".65"/>
        </g>

        <g class="ai-document-scan__paper" stroke="currentColor" stroke-linejoin="round">
            <path d="M121 50V149Q121 157 129 157H207 M153 14H209L239 44V134" opacity=".45"/>
            <path d="M137 21H203L231 49V143Q231 151 223 151H137Q129 151 129 143V29Q129 21 137 21Z"
                  fill="url(#scan-{{ $tool }}-glass)" stroke-width="2"/>
            <path d="M203 21V43Q203 49 209 49H231" fill="currentColor" fill-opacity=".22" stroke-width="2"/>
            <path d="M144 43H181" stroke-width="5" stroke-linecap="round"/>
            <path d="M144 54H171 M144 68H216 M144 78H204 M144 127H167" stroke-width="3" stroke-linecap="round" opacity=".72"/>
            <path d="M144 91H216V114H144Z M144 101H216 M165 91V114 M196 91V114" opacity=".85"/>
            <path d="M185 135Q199 116 195 129T202 128Q203 134 216 130" stroke-width="2" stroke-linecap="round"/>
        </g>

        <g class="ai-document-scan__beam">
            <path d="M105 53H255L262 87H98Z" fill="url(#scan-{{ $tool }}-light)"/>
            <rect x="48" y="85.75" width="264" height="2.5" fill="url(#scan-{{ $tool }}-beam)"/>
            <circle cx="98" cy="87" r="3" fill="white"/>
            <circle cx="262" cy="87" r="3" fill="white"/>
        </g>
    </svg>

    <strong>{{ $title }}</strong>
    <span>{{ $slot }}</span>
</div>
