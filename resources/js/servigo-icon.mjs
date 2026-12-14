// Fuente vectorial de Comercity. Regenerar los SVG con node resources/js/servigo-icon.mjs.
import { writeFileSync } from 'node:fs';

const repeat = (n, draw) => Array.from({ length: n }, (_, i) => draw(i)).join('');
function gradient(id, colors, direction = '') {
  const tag = direction.startsWith('cx') ? 'radialGradient' : 'linearGradient';
  const stops = colors.split(' ');
  return `<${tag} id="${id}"${direction ? " " + direction : ""}>${stops.map((stop, i) => {
    const [color, offset = +(i / (stops.length - 1)).toFixed(4), opacity = 1] = stop.split(':');
    return `<stop offset="${offset}" stop-color="#${color}" stop-opacity="${opacity}"/>`;
  }).join('')}</${tag}>`;
}
const down = 'x2="0" y2="1"';
const diagonal = 'x2="1" y2="1"';
const gold = 'a15b01 fffaaa ffb800 ffed6c d88000 ffc51b ffffee ffbd00 b76100';
const defs = `
  ${gradient('background', 'fafbff e0eeff bbdafb', 'cx=".43" cy=".4" r=".7"')}
  ${gradient('metal', gold, diagonal)}
  ${gradient('edge', 'ffe150 db8700 ffc000 ffeb68 ffa200 8a4100', down)}
  ${gradient('bronze', '8b4600 ffb900 743100 9d5500 f7ac00 7a3600', diagonal)}
  ${gradient('pin', '009dff 004df5:0.14 00198b:0.31 00115f:0.52 0038bb:0.72 008bff:0.91 00edff', 'x1=".12" y1="0" x2=".26" y2="1"')}
  ${gradient('pinDepth', '04eaff 0049e8 00147b 018dff 0037d1 001869 001152 0085ff', diagonal)}
  ${gradient('rim', 'fff 04ffff 005aff 0cefff 004aff 003bc0 34ffff', diagonal)}
  ${gradient('sky', '002985 008dff 00beff 85dbff e1fcff fff4ca', down)}
  ${gradient('cloud', 'fff ffffff:0.45 cdeaff 609dda', down)}
  ${gradient('sunwall', 'ffffe4 ffba2d fff4c7 ffa600 fff8c2', '')}
  ${gradient('stone', 'fff8dc ffcb72 7284ba 023db6 00318a', diagonal)}
  ${gradient('windows', '00206c 0084ff 6cfaff 1466c2 ffffcd ff9d00', down)}
  ${gradient('shade', '001551 014bee 00dfff 005bff 002871', diagonal)}
  ${gradient('warm', '003398 5fa7ff:0.19 ffde6d:0.4 fffdb3 fffff1', down)}
  ${gradient('leaves', 'eaff47 aada00 47a600 127800 004304 002b08', 'cx=".35" cy=".1" r=".86"')}
  ${gradient('mapRim', '0045cc 008cff:0.09 08ecff:0.15 275cab:0.19 ffae00:0.28 fff8bb:0.31 064eb5:0.42 0180fc:0.55 0052dc:0.68 00eaff:0.78 0046de:0.86 007eff')}
  ${gradient('map', '244980 6f9bca a7d4ff f1fbff', diagonal)}
  ${gradient('grass', '007d27 55cc00 ffee00', diagonal)}
  ${gradient('lens', '001134 0293da 003677:0.37 007fc8:0.55 00dffa:0.65 bfffff ffffff 00d0fa', diagonal)}
  ${gradient('reflection', 'c3fdff fff ffffff:1:0', diagonal)}
  ${gradient('handle', '001a76 0077d9 98ffff:0.18 0088ff:0.24 0047e9 001783 000c54', down)}
  ${gradient('flare', 'fff ffffff:0.12 ffe4f8:0.34:0.7 8affff:0.64:0.18 ffffff:1:0', 'cx=".5" cy=".5"')}
  <filter id="blur" x="-60%" y="-100%" width="220%" height="300%"><feGaussianBlur stdDeviation="4"/></filter>
  <path id="base" d="M39 394Q39 388 49 381L158 308Q170 300 187 301L360 310Q374 311 388 320L464 376Q482 390 466 400L393 448Q384 456 366 454L305 445Q295 443 281 446L184 466Q171 469 160 464L50 408Q39 403 39 394Z"/>
  <clipPath id="land"><use href="#base"/></clipPath>
  <path id="drop" d="M232 35C148 35 80 97 80 180C80 222 98 249 125 281L205 381Q212 393 221 381L334 273C360 246 376 214 376 174C376 96 313 35 232 35Z"/>
  <clipPath id="cityClip"><circle cx="227" cy="175" r="102"/></clipPath>
  <path id="cloudShape" fill="url(#cloud)" d="M0 21Q4 13 13 15Q16 7 24 8C25 -2 37 -3 43 5C48 0 60 1 61 11Q70 9 73 20Z"/>
  <g id="tree">
    <circle r="10" fill="url(#leaves)"/>
    <path d="M-8 -4L-6 -6M-4 -8L-3 -7M0 -9L2 -8M-6 -2L-4 -3M0 -5L2 -6M4 -6L5 -4M-8 1L-7 2" stroke="#efff4d" stroke-width="1.2" opacity=".53"/>
    <path d="M0 9V5L-3 1M0 7L4 2" stroke="#382907" fill="none" opacity=".8"/>
  </g>
  <g id="marker">
    <path fill="url(#edge)" stroke="#ffdc49" d="M0 55L-26 19A32 32 0 1 1 26 19Z"/>
    <path fill="#d87500" d="M-25 18L0 55V25Z"/>
    <path fill="#ffbf00" d="M25 18L0 55V25Z"/>
    <path d="M0 52V25" stroke="#fffdb5"/>
    <circle r="28" fill="url(#metal)" stroke="#ffea76"/>
    <circle r="24.7" fill="url(#shade)" stroke="#894600" stroke-width="1.6"/>
    <circle r="22" fill="#002456" opacity=".66"/>
    <path d="M-30 0A30 30 0 0 1 1 -30" fill="none" stroke="#ffffe0" stroke-width="2"/>
  </g>
  <g id="glint">
    <circle r="42" fill="url(#flare)"/>
    <path fill="#fff" d="M-25 -6L-3 -3L7 -21L3 -2L30 7L2 3L-6 18L-2 2Z"/>
  </g>`;

const trees = points => points.map(([x,y,r]) => `<use href="#tree" transform="translate(${x} ${y}) scale(${r/10})"/>`).join('');
const map = `<g id="mapa">
  <use href="#base" y="19" fill="#003590"/>
  <use href="#base" y="17" fill="url(#mapRim)"/>
  <path fill="url(#mapRim)" d="M39 393V410Q39 417 51 423L161 482Q169 487 185 483L281 462Q295 459 305 461L367 471Q382 474 394 466L467 418Q474 414 474 405V390Z"/>
  <use href="#base" fill="#faffff" stroke="#c9eaff" stroke-width="1.6"/>
  <g clip-path="url(#land)">
    <rect x="65" y="315" width="405" height="118" fill="url(#map)"/>
    <path fill="url(#map)" d="M72 374L158 315L402 317L461 388L451 389L355 377L341 389L206 372L174 403Z
      M84 405L126 380L223 410L177 443Z M195 454L232 426L274 408L305 421L282 442Z M284 407L313 392L334 395L311 415Z M305 435L316 426L382 442L374 445Z"/>
    <path d="M45 373L168 405L207 377L244 387L281 368L323 381L360 352L449 376M74 416L143 370L99 359M181 459L240 410L307 427L361 377L468 397M222 364L360 391M139 355L221 377M260 371L386 350" fill="none" stroke="#f4fbff" stroke-width="9"/>
    <path stroke="#fff" stroke-width="4" fill="url(#grass)" d="M51 394L73 376L100 384L72 404Z M110 424L164 409L214 421L174 456Z M324 418L362 386L451 397L391 436Z"/>
    <path d="M111 345L181 362L144 376L232 400L299 372L188 353L213 340L323 360L386 351L431 373L394 374L354 361L330 380L288 374L233 393L178 378L199 359L144 330Z" fill="#c6e3ff"/>
    <path d="M196 454L232 426L274 408L305 421L282 442ZM305 435L316 426L382 442L374 445Z" fill="url(#map)" stroke="#fff" stroke-width="3"/>
    <path d="M105 434C121 401 149 440 169 407S212 400 251 388L275 382" fill="none" stroke="#003982" stroke-width="12"/>
    <path d="M105 433C121 400 149 439 169 406S212 399 251 387L275 381" fill="none" stroke="#00e6ff" stroke-width="9"/>
    <path d="M105 429C121 396 149 435 169 402S212 395 251 383L275 377" fill="none" stroke="#fff" stroke-width="2"/>
    <g fill="#001447" filter="url(#blur)" opacity=".65">
      <ellipse cx="235" cy="365" rx="118" ry="28"/>
      <ellipse cx="154" cy="390" rx="40" ry="9"/>
      <ellipse cx="383" cy="371" rx="42" ry="14"/>
    </g>
  </g>
  ${trees([[137,387,11],[151,379,11],[161,388,11],[144,390,10],[367,366,13],[381,360,11],[391,369,11]])}
  <use href="#base" fill="none" stroke="#fff" stroke-width="1.5"/>
  <use href="#glint" transform="translate(175 467) scale(.48)"/>
</g>`;

function building(id, x, y, left, right, height, slope, n, m, color, glass, rows) {
  function face(side, width, columns, fill, windows) {
    const step = (width - 4) / columns;
    return `<g transform="matrix(${side} ${slope / width} 0 1 ${x} ${y})">
      <rect width="${width}" height="${height}" fill="url(#${fill})"/>
      ${repeat(columns, i => `<rect x="${2+i*step}" y="6" width="${step-2}" height="${height-7}" fill="url(#${windows})" stroke="${side < 0 && color === 'sunwall' ? '#d65b00' : '#021249'}" stroke-width="1"/>`)}
      ${repeat(rows, i => `<path d="M1 ${6+(i+1)*(height-6)/(rows+1)}h${width-2}" stroke="${side < 0 ? '#eea052' : '#082b69'}" stroke-width="1.5"/>`)}
      <path d="M0 0H${width}V${height}" fill="none" stroke="${side < 0 ? '#fff9cf' : '#7acaff'}" stroke-width="1.5"/>
    </g>`;
  }
  return `<g id="${id}">${face(-1,left,n,color,glass)}${face(1,right,m,'stone',glass === 'warm' ? 'warm' : 'shade')}</g>`;
}

const city = `<g id="ciudad" clip-path="url(#cityClip)">
  <circle cx="227" cy="175" r="103" fill="url(#sky)"/>
  <use href="#cloudShape" transform="translate(141 122)"/>
  <use href="#cloudShape" transform="translate(277 124)"/>
  <use href="#cloudShape" transform="translate(105 161) scale(.72)"/>
  <use href="#cloudShape" transform="translate(181 152) scale(.7)"/>
  ${building('azotea',181,141,27,20,47,13,1,1,'windows','windows',2)}
  ${building('oficinas',167,162,30,36,76,14,5,4,'stone','warm',5)}
  ${building('hotel',293,157,24,24,82,13,3,3,'stone','warm',6)}
  <path d="M245 83V100" stroke="white"/>
  ${repeat(3, i => `<path d="M${233-i*7} ${101+i*10}L245 ${94+i*7}l${10+i*7} ${7+i*3}v21h-${22+i*14}Z" fill="url(#sunwall)" stroke="#fff5bd"/>
  <path d="M245 ${94+i*7}l${10+i*7} ${7+i*3}v21H245Z" fill="url(#stone)" stroke="#c0dcff" stroke-width=".6"/>`)}
  ${building('torre',245,114,33,30,114,20,4,3,'sunwall','windows',5)}
  <path d="M245 115L245 198M234 122V188M226 128V190" stroke="#ffdc61" stroke-width="2"/>
  ${trees([[138,224,13],[150,219,11],[160,225,12],[309,209,13],[321,199,12],[300,218,13],[317,220,12]])}
  ${building('entrada',224,182,41,55,78,15,5,6,'sunwall','warm',3)}
  <path fill="#fff8c6" d="M183 198L224 182V256H220V190L183 202Z"/>
  <path fill="#003ba5" d="M224 182L280 198V204L224 189Z"/>
  <path d="M190 247V221L219 214V250M200 219V252M210 217V252" stroke="#fff6cf" stroke-width="3" fill="none"/>
  <path d="M190 220L219 212" stroke="#8b3910" stroke-width="2"/>
  <path fill="#ffed97" d="M169 252H239V270H169Z"/>
  ${trees([[151,231,12],[163,235,11],[174,238,13],[184,248,13],[194,256,10],[222,260,9],[234,251,11],[288,224,10]])}
  <circle cx="227" cy="175" r="102" fill="none" stroke="#042e73" stroke-width="9" opacity=".45" filter="url(#blur)"/>
</g>`;

const pin = `<g id="ubicacion">
  <use href="#drop" fill="url(#pinDepth)"/>
  <path fill="url(#pin)" stroke="url(#rim)" stroke-width="2" d="M212 367L112 244C58 168 120 43 231 43C338 43 402 169 334 256Z"/>
  <path d="M97 141Q126 60 198 49M109 236L212 367L253 323" fill="none" stroke="#fff" stroke-width="1.8"/>
  <path d="M99 147Q126 60 198 49M109 236L212 367L253 323" fill="none" stroke="cyan" stroke-width="6" filter="url(#blur)"/>
  <path d="M91 170C96 80 175 22 283 49C349 69 383 167 348 238" stroke="#00aeff" stroke-width="8" fill="none" filter="url(#blur)"/>
  <path d="M101 219Q131 271 212 365Q240 337 257 319" stroke="#00dbff" stroke-width="11" opacity=".65" fill="none" filter="url(#blur)"/>
  <path d="M104 228L212 367L257 320" fill="none" stroke="#afffff" stroke-width="1.7"/>
  <circle cx="230" cy="178" r="115" fill="#000f44" opacity=".8" filter="url(#blur)"/>
  <circle cx="227" cy="175" r="111" fill="url(#bronze)" stroke="#002164" stroke-width="3"/>
  <circle cx="227" cy="174" r="108" fill="none" stroke="url(#metal)" stroke-width="13"/>
  <circle cx="227" cy="174" r="113" fill="none" stroke="#fff6ad" stroke-width="1.3"/>
  <circle cx="227" cy="174" r="109" fill="none" stroke="url(#edge)" stroke-width="6"/>
  <circle cx="227" cy="174" r="104" fill="none" stroke="#985004" stroke-width="2"/>
  ${city}
  <circle cx="227" cy="175" r="101.5" fill="none" stroke="#ffd650"/>
  <use href="#glint" transform="translate(126 88)"/>
  <use href="#glint" transform="translate(159 99) scale(.46)"/>
  <use href="#glint" transform="translate(116 246) scale(.34)"/>
</g>`;

const markers = `<g id="marcadores">
  ${[[108,340,1],[261,387,1.03],[415,330,.91]].map(([x,y,scale])=>`<g transform="translate(${x} ${y}) scale(${scale})">
    <ellipse cx="6" cy="55" rx="22" ry="5" fill="#001740" opacity=".62" filter="url(#blur)"/>
    <use href="#marker"/>
  </g>`).join('')}
  <path id="llave" d="M97 346L109 335C107 328 113 322 120 324L115 329L116 332L119 333L125 328C126 335 120 341 114 339L102 352A4 4 0 1 1 97 346Z" fill="#f5fbff" stroke="#a3cafa"/>
  <circle cx="100" cy="349" r="1.6" fill="#002052"/>
  <g id="alojamiento" fill="white">
    <rect x="244" y="375" width="3" height="24" rx="1"/>
    <circle cx="252" cy="382" r="3.4"/>
    <path d="M248 386H256V381Q256 380 258 380H273Q279 380 279 386V398H276V394H247V391H276V389H248Z"/>
  </g>
  <path id="montanas" d="M398 337L407 325L411 330L419 316L434 337Z" fill="#fff"/>
  <path d="M405 337L414 326L410 335L419 328V316L434 337Z" fill="#98bff2"/>
  <path d="M414 337L419 328L426 337Z" fill="#edfaff"/>
</g>`;

const magnifier = `<g id="lupa">
  <ellipse cx="301" cy="296" rx="69" ry="65" fill="#001342" opacity=".55" filter="url(#blur)"/>
  <g id="mango" transform="translate(293 284) rotate(48)">
    <rect x="49" y="-20" width="129" height="40" rx="10" fill="url(#handle)" stroke="#001c9b"/>
    <rect x="54" y="-24" width="29" height="48" rx="8" fill="url(#edge)" stroke="#af5e00"/>
    <rect x="72" y="-23" width="17" height="46" rx="6" fill="url(#edge)" stroke="#8d4500" stroke-width="2"/>
    <path d="M79 -22Q64 0 79 22M87 -21Q74 0 87 21" fill="none" stroke="#ffed97" stroke-width="1.6"/>
    <path d="M91 -12H157" stroke="white" opacity=".9" stroke-width="1.5"/>
    <rect x="159" y="-21" width="16" height="42" rx="5" fill="url(#edge)" stroke="#fff390"/>
    <ellipse cx="175" rx="8" ry="20" fill="url(#bronze)" stroke="#fff69a" stroke-width="1.5"/>
  </g>
  <circle cx="293" cy="288" r="68" fill="url(#bronze)" stroke="#ffbd00"/>
  <circle cx="293" cy="283" r="63" fill="url(#metal)" stroke="url(#edge)" stroke-width="2"/>
  <circle cx="293" cy="283" r="60" fill="none" stroke="#fff59a"/>
  <circle cx="293" cy="284" r="53" fill="url(#lens)" stroke="#a85802" stroke-width="3"/>
  <circle cx="293" cy="283" r="52" fill="none" stroke="url(#reflection)" stroke-width="2"/>
  <path d="M248 285Q246 243 293 237Q328 236 338 274Q346 302 310 322Q264 340 248 285Z" fill="#00eaff" opacity=".16"/>
  <path d="M247 281Q253 241 291 240Q305 240 316 248Q292 276 247 281Z" fill="url(#reflection)" opacity=".58"/>
  <path d="M255 269Q272 242 303 246Q284 266 255 269Z" fill="white" opacity=".67"/>
  <path d="M272 319L323 250L331 256L286 324Z" fill="#fff" opacity=".1"/>
  <path d="M256 273Q268 246 292 244Q270 262 256 273Z" fill="white" opacity=".58"/>
  <ellipse cx="310" cy="300" rx="7" ry="2.5" transform="rotate(-38 310 300)" fill="white"/>
  <path d="M280 325Q326 332 338 286" fill="none" stroke="#fff" stroke-width="2" opacity=".7"/>
  <use href="#glint" transform="translate(335 320) scale(.54)"/>
</g>`;

function icon(size, box, background = '', transform = '') {
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="${box}" role="img" aria-labelledby="title">
<title id="title">Comercity</title>
<defs>${defs}
</defs>
${background}
<g${transform ? ` transform="${transform}"` : ""}>
${map}
${pin}
${markers}
${magnifier}
</g>
</svg>
`;
}

const output = new URL('../../public/images/', import.meta.url);
const backdrop = '<rect width="512" height="512" fill="url(#background)"/>';
writeFileSync(new URL('servigo-icon.svg', output), icon(512, '0 0 512 512', backdrop));
writeFileSync(new URL('servigo-logo.svg', output), icon(256, '29 35 454 454'));
writeFileSync(new URL('servigo-favicon.svg', output), icon(64, '29 35 454 454'));
writeFileSync(new URL('servigo-maskable.svg', output), icon(512, '0 0 512 512', backdrop, 'translate(51.2 51.2) scale(.8)'));

// El componente Blade comparte los trazados del icono de instalación.
// Cada instancia necesita sus propios identificadores para los degradados y las máscaras.
const art = ['<defs>', defs, '</defs>', map, pin, markers, magnifier].join('\n')
  .replace(/(id="|href="#|url\(#)/g, '$1{{ $prefix }}');
writeFileSync(new URL('../views/components/servigo-art.blade.php', import.meta.url),
  '{{-- Generado por resources/js/servigo-icon.mjs --}}\n' + art + '\n');
