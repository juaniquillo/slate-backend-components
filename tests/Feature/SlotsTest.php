<?php

declare(strict_types=1);

use Juaniquillo\BackendComponents\Components\DefaultContentsComponent;
use Juaniquillo\SlateBackendComponents\SlateBackendComponent;
use Juaniquillo\SlateBackendComponents\SlateComponentEnum;

it('stores named slots', function () {
    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->setSlot('title', 'Dialog title');

    expect($component->getSlot('title'))->toBe('Dialog title')
        ->and($component->hasSlot('title'))->toBeTrue()
        ->and($component->hasSlot('missing'))->toBeFalse()
        ->and($component->getSlot('missing'))->toBeNull()
        ->and($component->getSlots())->toBe(['title' => 'Dialog title']);
});

it('overwrites a slot set twice and in batch', function () {
    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->setSlot('title', 'First')
        ->setSlot('title', 'Second')
        ->setSlots(['footer' => 'Footer content']);

    expect($component->getSlots())->toBe(['title' => 'Second', 'footer' => 'Footer content']);
});

it('appends content to a slot', function () {
    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->addToSlot('footer', 'First')
        ->addToSlot('footer', 'Second');

    expect($component->getSlot('footer'))->toBe(['First', 'Second']);
});

it('leaves slots out of the exported array', function () {
    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->setSlot('title', 'Dialog title')
        ->setContent('Body');

    expect($component->toArray())->not->toHaveKey('slots');
});

it('processes slots into the attribute bag without merging them into attributes', function () {
    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->setSlot('title', 'Dialog title')
        ->setAttribute('id', 'profile-dialog');

    $bag = $component->getAttributeBag();

    expect($bag->getSlots())->toHaveKey('title')
        ->and($bag->getSlots()['title'])->toBeInstanceOf(DefaultContentsComponent::class)
        ->and($bag->getSlots()['title']->getContents())->toBe(['Dialog title'])
        ->and($bag->getAttributesAndProps())->toBe(['id' => 'profile-dialog']);
});

it('renders dialog-content slots', function () {
    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->setSlot('title', 'DialogTitleText')
        ->setSlot('description', 'DialogDescriptionText')
        ->setSlot('footer', 'DialogFooterText')
        ->setContent('DialogBody');

    $this->blade('{{ $component }}', ['component' => $component])
        ->assertSee('DialogTitleText')
        ->assertSee('DialogDescriptionText')
        ->assertSee('DialogFooterText')
        ->assertSee('DialogBody')
        ->assertSee('data-slot="dialog-title"', false);
});

it('renders component instances in slots', function () {
    $footerButton = (new SlateBackendComponent(SlateComponentEnum::BUTTON))->setContent('SaveChanges');

    $component = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
        ->setSlot('footer', $footerButton)
        ->setContent('DialogBody');

    $this->blade('{{ $component }}', ['component' => $component])
        ->assertSee('SaveChanges')
        ->assertSee('DialogBody');
});
