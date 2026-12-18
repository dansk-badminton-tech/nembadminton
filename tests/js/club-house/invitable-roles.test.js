import test from 'node:test';
import assert from 'node:assert/strict';
import {invitableRoles} from '../../../resources/js/admin-v2/views/club-house/invitable-roles.js';

const values = (roles) => roles.map(r => r.value);

test('a club admin can invite to every role', () => {
    assert.deepEqual(values(invitableRoles([{name: 'club-admin'}])), ['CLUB_ADMIN', 'COACH', 'PLAYER']);
});

test('a coach can invite coaches and players, not club admins', () => {
    assert.deepEqual(values(invitableRoles([{name: 'coach'}])), ['COACH', 'PLAYER']);
});

test('a player can invite only players', () => {
    assert.deepEqual(values(invitableRoles([{name: 'player'}])), ['PLAYER']);
});

test('the highest role decides', () => {
    assert.deepEqual(values(invitableRoles([{name: 'player'}, {name: 'coach'}])), ['COACH', 'PLAYER']);
});

test('a super admin can invite to every role', () => {
    assert.deepEqual(values(invitableRoles([{name: 'super-admin'}])), ['CLUB_ADMIN', 'COACH', 'PLAYER']);
});

test('no roles means no roles to invite to', () => {
    assert.deepEqual(invitableRoles(undefined), []);
    assert.deepEqual(invitableRoles([]), []);
});
