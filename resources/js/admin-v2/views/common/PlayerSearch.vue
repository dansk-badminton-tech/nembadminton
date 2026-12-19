<template>
    <div>
        <b-field>
            <b-autocomplete
                @update:modelValue="searchMembers"
                :open-on-focus="true"
                :clear-on-select="true"
                :clearable="true"
                :data="searchResult"
                :keep-first="true"
                :loading="$apollo.queries.membersSearch.loading || $apollo.queries.memberSearchTeamFight.loading"
                placeholder="Søg på spiller..."
                field="name"
                @focus="focusedFlag = true"
                @blur="focusedFlag = false"
                @select="addMember"
                @typing="searchMembers"
                :dusk="'player-search-autocomplete-' + slugify(category.name)"
                >
                <template #default="props">
                    <div class="media" :dusk="props.option.isInSquad ? 'is-in-squad' : null">
                        <div class="media-content">
                            {{ props.option.name }}
                            <b-icon
                                v-show="props.option.isInSquad"
                                icon="account-group"
                                size="is-small">
                            </b-icon>
                            <br>
                            <small>
                                {{ findPositions(props.option) }}
                            </small>
                        </div>
                    </div>
                </template>
                <template #empty>Ingen spiller fundet.</template>
            </b-autocomplete>
        </b-field>
    </div>
</template>

<script>
import {html} from "@/views/common/plain-text.js";
import {debounce, findPositions, resolveGenderFromCategory, slugify} from "../../helpers";
import gql from 'graphql-tag'
import {groupBy} from "lodash/collection";

import MemberSearchTeamFight from "../../../queries/memberSearchTeamFight.gql";

export default {
    name: "PlayerSearch",
    inject: ['clubhouseId'],
    methods: {
        findPositions,
        slugify,
        addMember(player, event) {
            if (player === null) {
                return;
            }
            this.$emit('select-player', player)
        },
        searchMembers: debounce(function (name) {
            this.querySearchName = name
        }, 300),
    },
    props: {
        category: Object,
        version: Date,
        squad: Object,
        scenarioId: [String, Number]
    },
    computed: {
        searchResult() {
            let removeDuplicates = Object.values(groupBy(this.memberSearchTeamFightResult, 'refId')).filter((v) => v.length === 1).flat()
            let allPlayers = removeDuplicates.concat(this.memberSearchResult)
            allPlayers = allPlayers.filter((v, i, a) => a.findIndex(t => (t.refId === v.refId)) === i)
            return allPlayers
        }
    },
    data() {
        return {
            memberSearchTeamFightResult: [],
            memberSearchResult: [],
            querySearchName: '',
            focusedFlag: false
        }
    },
    apollo: {
        memberSearchTeamFight: {
            query: MemberSearchTeamFight,
            variables() {
                return {
                    name: '%' + this.querySearchName + '%',
                    squadId: parseInt(this.squad.id),
                    scenarioId: this.scenarioId,
                    gender: resolveGenderFromCategory(this.category.category)
                }
            },
            fetchPolicy: "network-only",
            result({data, error}) {
                if(error){
                    this.memberSearchTeamFightResult = []
                    this.$buefy.snackbar.open({
                        duration: 4000,
                        type: 'is-danger',
                        message: html`Kunne ikke hente spillere fra holdrunde: ${error.message}`
                    })
                }else{
                    this.memberSearchTeamFightResult = data.memberSearchTeamFight.data
                }
            },
            skip() {
                return !this.focusedFlag
            }
        },
        membersSearch: {
            query: gql`query membersSearch($clubhouse: Int!, $name: String, $version: Date, $gender: [Gender!]){
                      membersSearch(clubhouse: $clubhouse, name: $name, orderBy: { column: NAME, order: ASC }, gender: $gender) {
                        data {
                          id
                          name
                          gender
                          refId
                          points(version: $version){
                            id
                            points
                            position
                            category
                            vintage
                          }
                        }
                      }
                    }
                `,
            fetchPolicy: "network-only",
            skip() {
                return !this.focusedFlag
            },
            variables() {
                let params = {
                    clubhouse: this.clubhouseId,
                    name: '%' + this.querySearchName + '%',
                    gender: resolveGenderFromCategory(this.category.category)
                }
                if(this?.squad?.version){
                    params.version = this?.squad?.version
                }else if(!!this.version){
                    params.version = this.version.toISOString().slice(0, 10)
                }
                return params
            },
            result(ApolloQueryResult, key) {
                if(ApolloQueryResult.hasOwnProperty('error')){
                    this.$buefy.snackbar.open({
                        duration: 4000,
                        type: 'is-danger',
                        message: 'Kunne ikke hente spillere fra holdrunde'
                    })
                }
                this.memberSearchResult = ApolloQueryResult.data.membersSearch.data
            }
        }
    }
}
</script>
