"use client";

import type { ChatMessage, ConversationSummary, DashboardRole } from "@kobbi/api-contracts";
import { useEffect, useMemo, useRef, useState, type FormEvent } from "react";
import { catalogDataSource } from "@/config/apiConfiguration";
import { communicationRoleLabels } from "../constants/communication";
import { readDashboardRequestErrorMessage } from "../errors";
import { createCommunicationApi } from "../api/communicationApi";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import type { AdministratorRole } from "@kobbi/api-contracts";
import styles from "./DashboardChat.module.css";

function formatMessageDate(value: string): string {
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat("en-NG", { dateStyle: "medium", timeStyle: "short" }).format(date);
}

export function DashboardChat({
  dashboardRole,
  storeSlug,
  conversationId,
}: {
  dashboardRole: DashboardRole;
  administratorRole: AdministratorRole;
  storeSlug?: string;
  conversationId?: string;
}) {
  const { authenticatedUserState } = useAuthenticatedUser();
  const actorKey = authenticatedUserState.status === "signedIn" ? authenticatedUserState.user.id : "signed-out";
  const api = useMemo(() => createCommunicationApi(dashboardRole === "store" ? storeSlug : undefined), [dashboardRole, storeSlug]);
  const [conversationsState, setConversationsState] = useState<
    | { actorKey: string; conversations: ConversationSummary[] }
    | { actorKey: string; error: string }
    | null
  >(null);
  const [selectedConversationId, setSelectedConversationId] = useState(conversationId ?? "");
  const [messagesState, setMessagesState] = useState<{ key: string; messages: ChatMessage[] } | { key: string; error: string } | null>(null);
  const [draft, setDraft] = useState("");
  const [sending, setSending] = useState(false);
  const [sendError, setSendError] = useState<{ key: string; message: string } | null>(null);
  const pendingSend = useRef<{ key: string; body: string; clientMessageId: string } | null>(null);
  const conversations = conversationsState?.actorKey === actorKey && "conversations" in conversationsState ? conversationsState.conversations : [];
  const isConversationsLoading = !conversationsState || conversationsState.actorKey !== actorKey;
  const selectedConversation = conversations.find((conversation) => conversation.id === selectedConversationId) ?? conversations[0] ?? null;
  const messagesKey = `${actorKey}:${selectedConversation?.id ?? "none"}`;
  const messages = messagesState?.key === messagesKey && "messages" in messagesState ? messagesState.messages : [];
  const isMessagesLoading = Boolean(selectedConversation) && (!messagesState || messagesState.key !== messagesKey);

  useEffect(() => {
    let isCurrent = true;
    api.listConversations()
      .then((result) => {
        if (!isCurrent) {
          return;
        }
        setConversationsState({ actorKey, conversations: result });
        setSelectedConversationId((current) => result.some((conversation) => conversation.id === current) ? current : result[0]?.id ?? "");
      })
      .catch((error: unknown) => isCurrent && setConversationsState({ actorKey, error: readDashboardRequestErrorMessage(error, "Messages could not load.") }));
    return () => {
      isCurrent = false;
    };
  }, [api, actorKey]);

  useEffect(() => {
    if (!selectedConversation) {
      return;
    }
    let isCurrent = true;
    const conversationId = selectedConversation.id;
    api.listMessages(conversationId)
      .then((result) => isCurrent && setMessagesState({ key: messagesKey, messages: result }))
      .catch((error: unknown) => isCurrent && setMessagesState({ key: messagesKey, error: readDashboardRequestErrorMessage(error, "Messages could not load.") }));
    const unsubscribe = api.subscribe?.((event) => {
          if (event.conversationId === conversationId) {
            setMessagesState((current) => {
              const prior = current?.key === messagesKey && "messages" in current ? current.messages : [];
              return { key: messagesKey, messages: prior.some((message) => message.id === event.message.id) ? prior : [...prior, event.message] };
            });
          }
        });
    return () => {
      isCurrent = false;
      unsubscribe?.();
    };
  }, [api, messagesKey, selectedConversation]);

  async function sendMessage(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!selectedConversation || !draft.trim()) {
      return;
    }
    setSending(true);
    setSendError(null);
    if (pendingSend.current?.key !== messagesKey || pendingSend.current.body !== draft) {
      pendingSend.current = { key: messagesKey, body: draft, clientMessageId: globalThis.crypto?.randomUUID?.() ?? `${Date.now()}-${Math.random().toString(36).slice(2)}` };
    }
    try {
      const message = await api.sendMessage({
        conversationId: selectedConversation.id,
        body: draft,
        clientMessageId: pendingSend.current.clientMessageId,
      });
      setMessagesState((current) => {
        const prior = current?.key === messagesKey && "messages" in current ? current.messages : [];
        return { key: messagesKey, messages: prior.some((item) => item.id === message.id) ? prior : [...prior, message] };
      });
      setDraft("");
      pendingSend.current = null;
    } catch (error) {
      setSendError({ key: messagesKey, message: readDashboardRequestErrorMessage(error, "Messages could not load.") });
    } finally {
      setSending(false);
    }
  }

  async function refreshConversation() {
    if (!selectedConversation) {
      return;
    }
    try {
      const [conversationList, messageList] = await Promise.all([
        api.listConversations(),
        api.listMessages(selectedConversation.id),
      ]);
      setConversationsState({ actorKey, conversations: conversationList });
      setMessagesState({ key: messagesKey, messages: messageList });
    } catch (error) {
      setMessagesState({ key: messagesKey, error: readDashboardRequestErrorMessage(error, "Messages could not load.") });
    }
  }

  return (
    <section className={styles.chat} aria-label="Messages">
      <div className={styles.chatToolbar}>
        <p>{catalogDataSource === "mock" ? "Preview conversations and replies remain in memory and are not sent to real users." : "Messages load from the service. Refresh to check for replies."}</p>
        <button type="button" onClick={refreshConversation} disabled={!selectedConversation}>Refresh</button>
      </div>
      <div className={styles.conversationLayout}>
        <nav className={styles.conversationList} aria-label="Conversations">
          {conversationsState?.actorKey === actorKey && "error" in conversationsState ? <p role="alert">{conversationsState.error}</p> : null}
          {conversations.map((conversation) => (
            <button
              type="button"
              key={conversation.id}
              className={styles.conversationButton}
              aria-current={conversation.id === selectedConversation?.id ? "true" : undefined}
              disabled={sending}
              onClick={() => setSelectedConversationId(conversation.id)}
            >
              <strong>{conversation.title}</strong>
              <span>{conversation.participants.map((participant) => participant.displayName).join(", ")}</span>
            </button>
          ))}
          {isConversationsLoading ? <p className={styles.emptyState}>Loading conversations…</p> : null}
          {conversations.length === 0 && !isConversationsLoading && !(conversationsState?.actorKey === actorKey && "error" in conversationsState) ? <p className={styles.emptyState}>No conversations are available for this account.</p> : null}
        </nav>
        <div className={styles.thread}>
          {selectedConversation ? (
            <>
              <header className={styles.threadHeading}>
                <h3>{selectedConversation.title}</h3>
                <p>{selectedConversation.participants.map((participant) => `${participant.displayName} · ${communicationRoleLabels[participant.role]}`).join(" / ")}</p>
              </header>
              <div className={styles.messages} aria-live={catalogDataSource === "mock" ? "polite" : undefined}>
                {messagesState?.key === messagesKey && "error" in messagesState ? <p role="alert">{messagesState.error}</p> : null}
                {isMessagesLoading ? <p className={styles.emptyState}>Loading messages…</p> : null}
                {messages.map((message) => (
                  <article className={styles.message} key={message.id}>
                    <div className={styles.messageMeta}>
                      <strong>{message.sender.displayName}</strong>
                      <span>{communicationRoleLabels[message.sender.role]}</span>
                      <time dateTime={message.sentAt}>{formatMessageDate(message.sentAt)}</time>
                    </div>
                    <p>{message.body}</p>
                  </article>
                ))}
                {messages.length === 0 && !isMessagesLoading && !(messagesState?.key === messagesKey && "error" in messagesState) ? <p className={styles.emptyState}>No messages in this conversation yet.</p> : null}
              </div>
              <form className={styles.replyForm} onSubmit={sendMessage}>
                {sendError?.key === messagesKey ? <p role="alert">{sendError.message}</p> : null}
                <label htmlFor="dashboard-message-draft">Write a reply</label>
                <textarea id="dashboard-message-draft" disabled={sending} value={draft} onChange={(event) => setDraft(event.target.value)} maxLength={4000} rows={3} />
                <div>
                  <span>{selectedConversation.canReply ? "Your name and role are attached by the service." : "This account can read but cannot reply."}</span>
                  <button type="submit" disabled={!selectedConversation.canReply || sending || !draft.trim()}>{sending ? "Sending…" : "Send reply"}</button>
                </div>
              </form>
            </>
          ) : <p className={styles.emptyState}>Choose a conversation to view its messages.</p>}
        </div>
      </div>
    </section>
  );
}
