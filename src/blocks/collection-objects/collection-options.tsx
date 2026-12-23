/**
 * Adds a panel to the Document Settings sidebar for controlling collection
 * options.
 */

import { PluginDocumentSettingPanel } from "@wordpress/editor";

import { useSelect, useDispatch } from "@wordpress/data";

import { useState, useEffect } from "@wordpress/element";

import {
  CheckboxControl,
  FormTokenField,
} from "@wordpress/components";

import { museum } from "../../icons";

// NOTE(wp-types): PluginDocumentSettingPanel's types don't accept the
// `opened` prop, but it is passed through and works at runtime; cast the
// component to keep behavior unchanged.
const PluginDocumentSettingPanelUntyped = PluginDocumentSettingPanel as any;

interface CollectionSettingsPanelProps {}

const CollectionSettingsPanel = (props: CollectionSettingsPanelProps) => {
  const WPM_PREFIX = "wpm_";

  const { editPost } = useDispatch("core/editor");

  const {
    postType,
    autoCollection,
    includeSubCollections,
    objectTags,
  } = useSelect((select) => {
    const { getCurrentPostType, getEditedPostAttribute } = select(
      "core/editor"
    ) as {
      getCurrentPostType: () => string;
      getEditedPostAttribute: (attribute: string) => any;
    };
    const postMeta = getEditedPostAttribute("meta") || {};
    return {
      postType: getCurrentPostType(),
      autoCollection: !!postMeta["wpm_auto_collection"],
      includeSubCollections: !!postMeta["wpm_include_sub_collections"],
      objectTags: postMeta["wpm_object_tags"] || [],
    };
  }, []);

  const updateMeta = (metaSlug: string, metaValue: unknown) => {
    editPost({
      meta: {
        [metaSlug]: metaValue,
      },
    });
  };

  // Initialize tokens from the post meta
  const [tokens, setTokens] = useState<string[]>([]);
  useEffect(() => setTokens(objectTags), [JSON.stringify(objectTags)]);

  // Update tokens and post meta when the value changes
  const handleTokenChange = (newTokens: (string | { value: string })[]) => {
    setTokens(newTokens as string[]);
    updateMeta("wpm_object_tags", newTokens);
  };

  if (postType !== WPM_PREFIX + "collection") {
    return null;
  }

  return (
    <PluginDocumentSettingPanelUntyped
      name="wpm-collection-settings-panel"
      title="Collection Settings"
      opened={true}
      icon={museum}
    >
      <CheckboxControl
        label="Automatically Add Objects to Collection"
        checked={autoCollection}
        onChange={(val) => updateMeta("wpm_auto_collection", val)}
      />
      {autoCollection && (
        <>
          <FormTokenField
            label="Object tags to include"
            value={tokens}
            onChange={handleTokenChange}
          />
        </>
      )}
      {!autoCollection && (
        <>
          <CheckboxControl
            label="Include Sub Collections"
            checked={includeSubCollections}
            onChange={(val) => updateMeta("wpm_include_sub_collections", val)}
          />
        </>
      )}
    </PluginDocumentSettingPanelUntyped>
  );
};

export default CollectionSettingsPanel;
