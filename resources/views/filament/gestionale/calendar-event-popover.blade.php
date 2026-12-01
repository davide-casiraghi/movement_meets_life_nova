{{-- Popover of a clicked event (Calendario). Filled by gestionaleCalendar.openDetail(). --}}
<div class="gest-evp-layer" x-show="detail" x-cloak x-on:keydown.escape.window="closeDetail()">
    <div class="gest-evp-backdrop" x-on:click="closeDetail()"></div>
    <template x-if="detail">
        <div class="gest-evp" role="dialog" aria-modal="true" x-bind:aria-label="detail.title" x-bind:style="'top:' + popover.top + 'px; left:' + popover.left + 'px'">
            <div class="gest-evp-head">
                <span class="gest-evp-dot" x-bind:style="'background:' + detail.color"></span>
                <div class="gest-evp-head-text">
                    <h3 x-text="detail.title"></h3>
                    <p class="gest-evp-when">Il <strong x-text="detail.day"></strong>, <span x-text="detail.time"></span></p>
                    <p class="gest-evp-price" x-show="detail.price">
                        <span>Valore prestazione <span x-text="detail.price"></span></span>
                        <span class="gest-evp-paid-wrap" x-show="detail.patient" x-on:click.outside="paidOpen = false">
                            <button type="button" class="gest-evp-paid" x-bind:class="detail.paid ? 'gest-evp-paid-yes' : 'gest-evp-paid-no'" x-on:click="paidOpen = ! paidOpen" aria-haspopup="listbox">
                                <span x-text="detail.paid ? 'Pagato' : 'Non pagato'"></span>
                                <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-sm" />
                            </button>
                            <span class="gest-evp-paid-menu" role="listbox" x-show="paidOpen" x-cloak>
                                <button type="button" role="option" x-bind:aria-selected="! detail.paid" x-bind:class="! detail.paid && 'gest-evp-opt-on'" x-on:click="setPaid(false)"><span class="gest-evp-check">✓</span> Non pagato</button>
                                <button type="button" role="option" x-bind:aria-selected="detail.paid" x-bind:class="detail.paid && 'gest-evp-opt-on'" x-on:click="setPaid(true)"><span class="gest-evp-check">✓</span> Pagato</button>
                            </span>
                        </span>
                    </p>
                </div>
                <span class="gest-evp-tools">
                    <span class="gest-evp-menu-wrap" x-on:click.outside="menuOpen = false">
                        <button type="button" class="gest-evp-icon-btn" aria-label="Altre azioni" x-on:click="menuOpen = ! menuOpen"><x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" /></button>
                        <span class="gest-evp-menu" x-show="menuOpen" x-cloak>
                            <button type="button" x-on:click="startDuplicate()">Duplica</button>
                        </span>
                    </span>
                    <button type="button" class="gest-evp-icon-btn" aria-label="Chiudi" x-on:click="closeDetail()"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                </span>
            </div>

            <template x-if="detail.patient">
                <div class="gest-evp-patient">
                    <x-filament::icon icon="heroicon-s-user-group" class="gest-evp-ico" />
                    <a x-bind:href="detail.patient.url" class="gest-evp-patient-name" x-text="detail.patient.name"></a>
                    <a x-bind:href="detail.patient.url" class="gest-evp-folder">Cartella <x-filament::icon icon="heroicon-s-folder" class="gest-icon-sm" /></a>
                </div>
            </template>

            <div class="gest-evp-info">
                <p><x-filament::icon icon="heroicon-o-calendar" class="gest-evp-ico" /> <span x-text="detail.calendar"></span></p>
                <p x-show="detail.professional"><x-filament::icon icon="heroicon-s-user" class="gest-evp-ico" /> <span>In carico a <span x-text="detail.professional"></span></span></p>
            </div>

            <div class="gest-evp-foot">
                <span class="gest-evp-status"><x-filament::icon icon="heroicon-o-briefcase" class="gest-icon-sm" /> <span x-text="detail.status"></span></span>
                <span class="gest-evp-actions">
                    <button type="button" class="gest-evp-delete" x-on:click="remove()">Elimina</button>
                    <button type="button" class="gest-btn-dark" x-on:click="edit()">Modifica</button>
                </span>
            </div>
        </div>
    </template>
</div>
